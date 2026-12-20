<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class VendorImportService
{
    /**
     * Maximum number of rows accepted in a single import.
     */
    public const MAX_ROWS = 5000;

    protected $ActivityLogsService;

    public function __construct(ActivityLogsService $ActivityLogsService)
    {
        $this->ActivityLogsService = $ActivityLogsService;
    }

    /**
     * Preview the rows without touching the database.
     */
    public function preview(array $rows, User $user)
    {
        $state = $this->initialState();
        $preview = [
            'total'   => count($rows),
            'create'  => 0,
            'update'  => 0,
            'failed'  => 0,
            'rows'    => [],
        ];

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 2;
            $result = $this->processRow($row, $rowNumber, $user, $state, true);
            $preview['rows'][] = $result['row'];

            if ($result['row']['action'] === 'create') {
                $preview['create']++;
            } elseif ($result['row']['action'] === 'update') {
                $preview['update']++;
            } else {
                $preview['failed']++;
            }
        }

        return $preview;
    }

    /**
     * Strict validation for the external vendors sync.
     *
     * The external sync aborts the whole operation when any vendor has an
     * invalid or missing email (the old manual import keeps its lenient
     * username fallback). Returns errors keyed by "rows.{index}".
     *
     * @return array<string, array<int, string>>
     */
    public function validateExternalRows(array $rows)
    {
        $errors = [];

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 2;

            if (!is_array($row)) {
                $errors['rows.' . $index][] = trans('admin.Invalid row data') . ' (' . trans('admin.Row') . ' ' . $rowNumber . ')';
                continue;
            }

            $data = $this->normalizeRow($row);
            $name = trim((string) ($data['name'] ?? ''));
            $rawEmail = trim((string) ($data['email'] ?? ''));
            $emailInfo = $this->normalizeEmail($rawEmail);

            if (!$emailInfo['valid']) {
                $errors['rows.' . $index][] = trans('admin.Invalid vendor email on row :row (:name): :email', [
                    'row'   => $rowNumber,
                    'name'  => $name !== '' ? $name : '-',
                    'email' => $rawEmail !== '' ? $rawEmail : '-',
                ]);
            }
        }

        return $errors;
    }

    /**
     * Import vendors, updating existing ones matched by email/username.
     */
    public function import(array $rows, User $user)
    {
        $state = $this->initialState();
        $summary = [
            'total'       => count($rows),
            'created'     => 0,
            'updated'     => 0,
            'failed'      => 0,
            'errors'      => [],
            'warnings'    => [],
            'credentials' => [],
        ];

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 2;
            $result = $this->processRow($row, $rowNumber, $user, $state, false);

            if ($result['warning']) {
                $summary['warnings'][] = [
                    'row'     => $rowNumber,
                    'name'    => $result['row']['name'],
                    'message' => $result['warning'],
                ];
            }

            if ($result['error']) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'row'     => $rowNumber,
                    'name'    => $result['row']['name'],
                    'message' => $result['error'],
                ];

                continue;
            }

            if ($result['row']['action'] === 'create') {
                $summary['created']++;
                $summary['credentials'][] = $result['credentials'];
            } elseif ($result['row']['action'] === 'update') {
                $summary['updated']++;
            }
        }

        return $summary;
    }

    /**
     * Shared single-row processor used by preview and import.
     */
    private function processRow($row, $rowNumber, User $user, array &$state, $dryRun)
    {
        $output = [
            'row' => [
                'row'      => $rowNumber,
                'code'     => '',
                'name'     => '',
                'phone'    => '',
                'email'    => '',
                'username' => '',
                'external_id' => '',
                'status'   => Vendor::STATUS_ACTIVE,
                'action'   => 'error',
                'message'  => '',
            ],
            'error'       => null,
            'warning'     => null,
            'credentials' => null,
        ];

        if (!is_array($row)) {
            $output['error'] = trans('admin.Invalid row data');
            $output['row']['message'] = $output['error'];

            return $output;
        }

        $data = $this->normalizeRow($row);

        $validator = Validator::make($data, [
            'source_id'  => 'nullable|string|max:100',
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:50',
            'email'      => 'nullable|string|max:255',
            'address'    => 'nullable|string',
            'is_visible' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            $output['error'] = $validator->errors()->first();
            $output['row']['name'] = $data['name'];
            $output['row']['message'] = $output['error'];

            return $output;
        }

        $clean = $validator->validated();
        $externalId = $clean['source_id'] ?? null;
        $emailInfo = $this->normalizeEmail($clean['email'] ?? '');
        $username = $emailInfo['username'];
        $email = $emailInfo['email'];
        $status = $this->normalizeStatus($clean['is_visible'] ?? null);

        $output['row']['name'] = $clean['name'];
        $output['row']['phone'] = $clean['phone'] ?? '';
        $output['row']['email'] = $email ?: ($emailInfo['raw_username'] ?? '');
        $output['row']['username'] = $username;
        $output['row']['external_id'] = (string) ($externalId ?? '');
        $output['row']['status'] = $status;

        if (!$emailInfo['valid']) {
            $output['warning'] = trans('admin.Invalid email, vendor can log in with the username');
        }

        $lookupKey = $username !== '' ? mb_strtolower($username, 'UTF-8') : '';

        // Match the external vendor id first, then fall back to email/username.
        $matchedUserId = null;
        $matchedByExternalId = false;

        if ($externalId !== null && isset($state['vendorUsersByExternalId'][$externalId])) {
            $matchedUserId = $state['vendorUsersByExternalId'][$externalId];
            $matchedByExternalId = true;
        } elseif ($email !== null && isset($state['vendorUsersByEmail'][$email])) {
            $matchedUserId = $state['vendorUsersByEmail'][$email];
        } elseif ($lookupKey !== '' && isset($state['vendorUsersByUsername'][$lookupKey])) {
            $matchedUserId = $state['vendorUsersByUsername'][$lookupKey];
        }

        // Same-file duplicate: update the vendor created/updated earlier in this batch.
        if (!$matchedUserId && $lookupKey !== '' && isset($state['batchVendors'][$lookupKey])) {
            $matchedUserId = $state['batchVendors'][$lookupKey];
        }

        // Same-file duplicate by external id with a different email.
        if (!$matchedUserId && $externalId !== null && isset($state['batchExternalIds'][$externalId])) {
            $matchedUserId = $state['batchExternalIds'][$externalId];
        }

        // A vendor matched by email/username must not switch to a different external id.
        if ($matchedUserId && !$matchedByExternalId && $externalId !== null) {
            $matchedVendor = $state['users'][$matchedUserId]['vendor'] ?? null;

            if ($matchedVendor && !empty($matchedVendor->external_id) && (string) $matchedVendor->external_id !== (string) $externalId) {
                $output['error'] = trans('admin.External ID is already linked to another vendor.');
                $output['row']['message'] = $output['error'];

                return $output;
            }
        }

        if ($dryRun && $lookupKey !== '' && isset($state['batchPreview'][$lookupKey])) {
            $output['row']['action'] = 'update';
            $output['row']['code'] = $state['batchPreview'][$lookupKey];
            $output['row']['message'] = $output['warning'] ?: '';

            return $output;
        }

        if ($dryRun && $externalId !== null && isset($state['batchPreviewExternal'][$externalId])) {
            $output['row']['action'] = 'update';
            $output['row']['code'] = $state['batchPreviewExternal'][$externalId];
            $output['row']['message'] = $output['warning'] ?: '';

            return $output;
        }

        if ($matchedUserId) {
            if (!$user->has_permission('update-vendors')) {
                $output['error'] = trans('admin.You do not have permission to update vendors');
                $output['row']['message'] = $output['error'];

                return $output;
            }

            $existingUser = $state['users'][$matchedUserId]['user'];
            $existingVendor = $state['users'][$matchedUserId]['vendor'];

            $code = $existingVendor ? $existingVendor->code : '';
            $output['row']['action'] = 'update';
            $output['row']['code'] = $code;
            $output['row']['message'] = $output['warning'] ?: '';

            if ($dryRun) {
                return $output;
            }

            try {
                $vendor = DB::transaction(function () use ($existingUser, $existingVendor, $clean, $email, $status, $externalId) {
                    $vendor = $existingVendor;

                    if (!$vendor) {
                        $vendor = Vendor::create([
                            'user_id'     => $existingUser->id,
                            'external_id' => $externalId,
                            'name'        => $clean['name'],
                            'phone'       => $clean['phone'] ?? null,
                            'description' => $clean['address'] ?? null,
                            'status'      => $status,
                        ]);
                    } else {
                        if (empty($vendor->code)) {
                            $vendor->code = Vendor::nextCode();
                        }

                        if ($externalId !== null) {
                            $vendor->external_id = $externalId;
                        }

                        $vendor->name = $clean['name'];
                        $vendor->phone = $clean['phone'] ?? null;

                        if (!empty($clean['address'])) {
                            $vendor->description = $clean['address'];
                        }

                        $vendor->status = $status;
                        $vendor->save();
                    }

                    $existingUser->name = $clean['name'];

                    if ($email && $this->isEmailFree($existingUser->id, $email)) {
                        $existingUser->email = $email;
                    }

                    $existingUser->save();

                    return $vendor;
                });

                $state['users'][$matchedUserId]['vendor'] = $vendor;
                $state['users'][$matchedUserId]['user'] = $existingUser;
                if ($lookupKey !== '') {
                    $state['batchVendors'][$lookupKey] = $matchedUserId;
                }
                if (!empty($vendor->external_id)) {
                    $state['vendorUsersByExternalId'][(string) $vendor->external_id] = $matchedUserId;
                    $state['batchExternalIds'][(string) $vendor->external_id] = $matchedUserId;
                }

                $this->log($vendor->id, 'update', $user->id);
                $output['row']['code'] = $vendor->code;
            } catch (\Throwable $e) {
                $output['error'] = $e->getMessage();
                $output['row']['action'] = 'error';
                $output['row']['message'] = $output['error'];
            }

            return $output;
        }

        // New vendor: make sure the username / email are not used by a non-vendor account.
        if ($lookupKey !== '' && isset($state['otherUsernames'][$lookupKey])) {
            $output['error'] = trans('admin.Username is already used by another account');
            $output['row']['message'] = $output['error'];

            return $output;
        }

        if ($email !== null && isset($state['otherEmails'][$email])) {
            $output['error'] = trans('admin.Email is already used by another account');
            $output['row']['message'] = $output['error'];

            return $output;
        }

        if ($username === '') {
            $output['error'] = trans('admin.Vendor name is required.');
            $output['row']['message'] = $output['error'];

            return $output;
        }

        $output['row']['action'] = 'create';

        if ($dryRun) {
            $code = (string) $state['nextCode'];
            $state['nextCode']++;
            $output['row']['code'] = $code;
            $output['row']['message'] = $output['warning'] ?: '';

            // Reserve within preview so duplicate rows in the same file are detected.
            $state['batchPreview'][$lookupKey] = $code;

            if ($externalId !== null) {
                $state['batchPreviewExternal'][$externalId] = $code;
            }

            return $output;
        }

        $password = Str::random(12);

        try {
            $vendor = DB::transaction(function () use ($clean, $username, $email, $status, $password, $externalId) {
                $newUser = User::create([
                    'name'     => $clean['name'],
                    'username' => $username,
                    'email'    => $email,
                    'password' => Hash::make($password),
                ]);

                $permissions = Permission::whereIn('name', ['read-products'])->pluck('name')->all();
                $newUser->syncPermissions($permissions);

                return Vendor::create([
                    'user_id'     => $newUser->id,
                    'external_id' => $externalId,
                    'name'        => $clean['name'],
                    'phone'       => $clean['phone'] ?? null,
                    'description' => $clean['address'] ?? null,
                    'status'      => $status,
                ]);
            });

            $newUser = $vendor->user;

            $state['users'][$newUser->id] = ['user' => $newUser, 'vendor' => $vendor];
            if ($email !== null) {
                $state['vendorUsersByEmail'][$email] = $newUser->id;
            }
            $state['vendorUsersByUsername'][$lookupKey] = $newUser->id;
            $state['batchVendors'][$lookupKey] = $newUser->id;
            if ($externalId !== null) {
                $state['vendorUsersByExternalId'][$externalId] = $newUser->id;
                $state['batchExternalIds'][$externalId] = $newUser->id;
            }

            $this->log($vendor->id, 'create', $user->id);

            $output['row']['code'] = $vendor->code;
            $output['row']['message'] = $output['warning'] ?: '';
            $output['credentials'] = [
                'row'      => $rowNumber,
                'code'     => $vendor->code,
                'name'     => $vendor->name,
                'username' => $username,
                'password' => $password,
            ];
        } catch (\Throwable $e) {
            $output['error'] = $e->getMessage();
            $output['row']['action'] = 'error';
            $output['row']['message'] = $output['error'];
        }

        return $output;
    }

    private function initialState()
    {
        $state = [
            'users'                  => [],
            'vendorUsersByEmail'     => [],
            'vendorUsersByUsername'  => [],
            'vendorUsersByExternalId'=> [],
            'otherUsernames'         => [],
            'otherEmails'            => [],
            'batchVendors'           => [],
            'batchExternalIds'       => [],
            'batchPreview'           => [],
            'batchPreviewExternal'   => [],
            'nextCode'               => (int) Vendor::nextCode(),
        ];

        foreach (User::with('vendor')->get() as $user) {
            $state['users'][$user->id] = ['user' => $user, 'vendor' => $user->vendor];

            $usernameKey = mb_strtolower(trim((string) $user->username), 'UTF-8');
            $emailKey = mb_strtolower(trim((string) $user->email), 'UTF-8');

            if ($user->vendor) {
                if ($usernameKey !== '') {
                    $state['vendorUsersByUsername'][$usernameKey] = $user->id;
                }
                if ($emailKey !== '') {
                    $state['vendorUsersByEmail'][$emailKey] = $user->id;
                }
                if (!empty($user->vendor->external_id)) {
                    $state['vendorUsersByExternalId'][(string) $user->vendor->external_id] = $user->id;
                }
            } else {
                if ($usernameKey !== '') {
                    $state['otherUsernames'][$usernameKey] = $user->id;
                }
                if ($emailKey !== '') {
                    $state['otherEmails'][$emailKey] = $user->id;
                }
            }
        }

        return $state;
    }

    private function isEmailFree($userId, $email)
    {
        return !User::where('email', $email)
            ->where('id', '!=', $userId)
            ->exists();
    }

    /**
     * Normalize the incoming row so header casing / Arabic headers are supported.
     */
    private function normalizeRow(array $row)
    {
        $normalizedKeys = [];

        foreach ($row as $key => $value) {
            $cleanKey = preg_replace('/^\xEF\xBB\xBF/', '', (string) $key);
            $normalizedKeys[trim(mb_strtolower($cleanKey, 'UTF-8'))] = $value;
        }

        $row = $normalizedKeys;

        $aliases = [
            'source_id'  => ['vendorid', 'vendor_id', 'id'],
            'name'       => ['vendorname', 'vendor_name', 'name', 'vendor name', 'اسم التاجر', 'اسم المتجر', 'الاسم'],
            'phone'      => ['phone', 'mobile', 'telephone', 'الهاتف', 'التليفون', 'رقم الهاتف', 'الموبايل'],
            'email'      => ['email', 'email address', 'البريد', 'البريد الالكتروني', 'البريد الإلكتروني', 'الايميل'],
            'address'    => ['address', 'description', 'العنوان', 'الوصف', 'العنوان بالتفصيل'],
            'is_visible' => ['is_visible', 'isvisible', 'visible', 'status', 'الحالة', 'ظاهر'],
            'is_in_filter' => ['is_in_filter', 'isinfilter', 'in_filter'],
            'timestamp'  => ['timestamp', 'created_at', 'created at'],
        ];

        $normalized = [
            'source_id'    => null,
            'name'         => '',
            'phone'        => null,
            'email'        => null,
            'address'      => null,
            'is_visible'   => null,
            'is_in_filter' => null,
            'timestamp'    => null,
        ];

        foreach ($aliases as $field => $keys) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $row)) {
                    $normalized[$field] = $row[$key];
                    break;
                }
            }
        }

        $normalized['source_id'] = $this->nullIfBlank($normalized['source_id'] ?? null);

        if ($normalized['source_id'] !== null) {
            $normalized['source_id'] = trim((string) $normalized['source_id']);
        }

        $normalized['name'] = trim((string) $normalized['name']);
        $normalized['phone'] = $this->nullIfBlank($normalized['phone']);
        $normalized['email'] = $this->nullIfBlank($normalized['email']);
        $normalized['address'] = $this->nullIfBlank($normalized['address']);
        $normalized['is_visible'] = $this->nullIfBlank($normalized['is_visible']);

        if ($normalized['phone'] !== null) {
            $normalized['phone'] = trim((string) $normalized['phone']);
        }

        if ($normalized['email'] !== null) {
            $normalized['email'] = trim((string) $normalized['email']);
        }

        if ($normalized['address'] !== null) {
            $normalized['address'] = trim((string) $normalized['address']);
        }

        if ($normalized['is_visible'] !== null) {
            $normalized['is_visible'] = trim((string) $normalized['is_visible']);
        }

        return $normalized;
    }

    /**
     * Clean the email value and build the login username.
     * Invalid emails fall back to the raw value as username and a null email.
     */
    private function normalizeEmail($raw)
    {
        $raw = trim((string) $raw);
        $raw = trim($raw, "\"'");
        $compact = preg_replace('/\s+/u', '', $raw);

        if ($compact !== '' && filter_var($compact, FILTER_VALIDATE_EMAIL)) {
            $email = mb_strtolower($compact, 'UTF-8');

            return [
                'email'        => $email,
                'username'     => $email,
                'raw_username' => $raw,
                'valid'        => true,
            ];
        }

        return [
            'email'        => null,
            'username'     => $raw !== '' ? $raw : $compact,
            'raw_username' => $raw,
            'valid'        => false,
        ];
    }

    private function normalizeStatus($value)
    {
        if ($value === null || trim((string) $value) === '') {
            return Vendor::STATUS_ACTIVE;
        }

        $status = mb_strtolower(trim((string) $value), 'UTF-8');

        if (in_array($status, ['0', 'false', 'no', 'inactive', 'suspended', 'غير نشط', 'موقوف', 'معطل'], true)) {
            return Vendor::STATUS_SUSPENDED;
        }

        return Vendor::STATUS_ACTIVE;
    }

    private function nullIfBlank($value)
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function log($vendorId, $description, $userId)
    {
        $this->ActivityLogsService->insert([
            'subject_id'   => $vendorId,
            'subject_type' => 'App\Models\Vendor',
            'description'  => $description,
            'causer_id'    => $userId,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);
    }
}
