<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use OpenApi\Attributes as OA;

class UserRegistrationController extends Controller
{
    /**
     * Standard API response.
     */
    private function response(
        string $message,
        mixed $data = null,
        int $status = 200
    ) {
        return response()->json([
            'success' => $status < 400,
            'message' => $message,
            'data' => $data,
        ], $status);
    }


    
    #[OA\Get(
        path: '/v1/admin/registrations',
        operationId: 'listPendingRegistrations',
        summary: 'List pending staff registrations',
        description: 'Retrieves staff registrations awaiting administrator approval. Results are paginated.',
        tags: ['User Registrations'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Pagination page number',
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Number of registrations per page',
                schema: new OA\Schema(type: 'integer', default: 15)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pending registrations retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Pending registrations retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'current_page', type: 'integer', example: 1),
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 15),
                                            new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                                            new OA\Property(property: 'approval_status', type: 'string', example: 'pending'),
                                            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                                        ]
                                    )
                                ),
                                new OA\Property(property: 'first_page_url', type: 'string', nullable: true),
                                new OA\Property(property: 'from', type: 'integer', nullable: true),
                                new OA\Property(property: 'last_page', type: 'integer', example: 3),
                                new OA\Property(property: 'last_page_url', type: 'string', nullable: true),
                                new OA\Property(property: 'next_page_url', type: 'string', nullable: true),
                                new OA\Property(property: 'path', type: 'string'),
                                new OA\Property(property: 'per_page', type: 'integer', example: 15),
                                new OA\Property(property: 'prev_page_url', type: 'string', nullable: true),
                                new OA\Property(property: 'to', type: 'integer', nullable: true),
                                new OA\Property(property: 'total', type: 'integer', example: 32),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'User does not have administrator privileges'
            ),
        ]
    )]
    /**
     * List pending staff registrations.
     */
    public function index(Request $request)
    {
        $registrations = User::query()
            ->where('approval_status', User::APPROVAL_PENDING)
            ->orderBy('created_at')
            ->paginate($request->integer('per_page', 15));

        return $this->response(
            'Pending registrations retrieved successfully.',
            $registrations
        );
    }



    #[OA\Post(
        path: '/v1/admin/registrations/{id}/approve',
        operationId: 'approveStaffRegistration',
        summary: 'Approve a staff registration',
        description: 'Approves a pending staff registration and assigns the selected Spatie role. Only a super-admin can assign the admin role. The super-admin role cannot be assigned through this endpoint.',
        tags: ['User Registrations'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID of the user registration',
                schema: new OA\Schema(type: 'integer', example: 15)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['role'],
                properties: [
                    new OA\Property(
                        property: 'role',
                        type: 'string',
                        description: 'Existing Spatie role to assign to the user. The super-admin role is not allowed.',
                        example: 'doctor'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registration approved and role assigned successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Registration approved and role assigned successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 15),
                                        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                                        new OA\Property(property: 'approval_status', type: 'string', example: 'approved'),
                                        new OA\Property(
                                            property: 'roles',
                                            type: 'array',
                                            items: new OA\Items(type: 'string'),
                                            example: ['doctor']
                                        ),
                                        new OA\Property(
                                            property: 'permissions',
                                            type: 'array',
                                            items: new OA\Items(type: 'string'),
                                            example: []
                                        ),
                                        new OA\Property(
                                            property: 'practitioner',
                                            type: 'object',
                                            nullable: true
                                        ),
                                    ]
                                ),
                                new OA\Property(property: 'approved_at', type: 'string', format: 'date-time'),
                                new OA\Property(property: 'approved_by', type: 'integer', example: 2),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Insufficient privileges to assign the requested role'
            ),
            new OA\Response(
                response: 404,
                description: 'Registration or requested role not found'
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed or registration is no longer pending'
            ),
        ]
    )]
    /**
     * Approve a registration and assign a role.
     */
    public function approve(Request $request, int $id)
    {
        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name'),
                Rule::notIn(['super-admin']),
            ],
        ]);

        $admin = $request->user();

        // Only a super-admin can assign the admin role.
        if (
            $validated['role'] === 'admin'
            && !$admin->hasRole('super-admin')
        ) {
            return $this->response(
                'Only a super-admin can assign the admin role.',
                null,
                403
            );
        }

        $user = DB::transaction(function () use ($id, $validated, $admin) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($user->approval_status !== User::APPROVAL_PENDING) {
                abort(422, 'This registration is no longer pending approval.');
            }

            if ($user->hasRole('super-admin')) {
                abort(403, 'This account cannot be approved through this process.');
            }

            $role = Role::query()
                ->where('name', $validated['role'])
                ->where('guard_name', 'web')
                ->firstOrFail();

            $user->syncRoles([$role]);

            $user->forceFill([
                'approval_status' => User::APPROVAL_APPROVED,
                'approved_at' => now(),
                'approved_by' => $admin->id,
            ])->save();

            return $user->fresh();
        });

        return $this->response(
            'Registration approved and role assigned successfully.',
            [
                'user' => $user->profile,
                'approved_at' => $user->approved_at,
                'approved_by' => $user->approved_by,
            ]
        );
    }


    #[OA\Post(
        path: '/v1/admin/registrations/{id}/reject',
        operationId: 'rejectStaffRegistration',
        summary: 'Reject a staff registration',
        description: 'Rejects a pending registration or revokes an already-approved staff account. All active Sanctum tokens and assigned roles are revoked.',
        tags: ['User Registrations'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID of the user registration',
                schema: new OA\Schema(type: 'integer', example: 15)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User registration rejected successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'User registration rejected successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 15),
                                        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                                        new OA\Property(property: 'approval_status', type: 'string', example: 'rejected'),
                                        new OA\Property(
                                            property: 'roles',
                                            type: 'array',
                                            items: new OA\Items(type: 'string'),
                                            example: []
                                        ),
                                    ]
                                ),
                                new OA\Property(property: 'approval_status', type: 'string', example: 'rejected'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'User cannot reject this account'
            ),
            new OA\Response(
                response: 404,
                description: 'Registration not found'
            ),
            new OA\Response(
                response: 422,
                description: 'Registration has already been rejected'
            ),
        ]
    )]
    /**
     * Reject a registration or revoke an approved account.
     */
    public function reject(Request $request, int $id)
    {
        $admin = $request->user();

        $user = DB::transaction(function () use ($id, $admin) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($user->id === $admin->id) {
                abort(403, 'You cannot reject your own account.');
            }

            if ($user->hasRole('super-admin')) {
                abort(403, 'A super-admin account cannot be rejected through this process.');
            }

            if ($user->approval_status === User::APPROVAL_REJECTED) {
                abort(422, 'This account has already been rejected.');
            }

            $user->forceFill([
                'approval_status' => User::APPROVAL_REJECTED,
            ])->save();

            // Revoke all active Sanctum tokens.
            $user->tokens()->delete();

            // Remove previously assigned application roles.
            $user->syncRoles([]);

            return $user->fresh();
        });

        return $this->response(
            'User registration rejected successfully.',
            [
                'user' => $user->profile,
                'approval_status' => $user->approval_status,
            ]
        );
    }



    #[OA\Get(
        path: '/v1/admin/staff',
        operationId: 'listApprovedStaff',
        summary: 'List approved staff accounts',
        description: 'Retrieves paginated approved staff accounts. Supports searching by name or email, filtering by role and account status. Admins cannot view administrator accounts. Super-admins can view administrator accounts. Super-admin accounts are excluded.',
        tags: ['Staff Management'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Search staff by name or email address',
                schema: new OA\Schema(
                    type: 'string',
                    maxLength: 255,
                    example: 'John'
                )
            ),
            new OA\Parameter(
                name: 'role',
                in: 'query',
                required: false,
                description: 'Filter staff by assigned role',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'doctor'
                )
            ),
            new OA\Parameter(
                name: 'account_status',
                in: 'query',
                required: false,
                description: 'Filter by account status',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['active', 'inactive'],
                    example: 'active'
                )
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Number of records per page (1–100)',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    default: 15
                )
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Pagination page number',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    default: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Staff accounts retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Staff accounts retrieved successfully.'
                        ),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'current_page',
                                    type: 'integer',
                                    example: 1
                                ),
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(
                                                property: 'id',
                                                type: 'integer',
                                                example: 15
                                            ),
                                            new OA\Property(
                                                property: 'name',
                                                type: 'string',
                                                example: 'John Doe'
                                            ),
                                            new OA\Property(
                                                property: 'email',
                                                type: 'string',
                                                format: 'email',
                                                example: 'john@example.com'
                                            ),
                                            new OA\Property(
                                                property: 'approval_status',
                                                type: 'string',
                                                example: 'approved'
                                            ),
                                            new OA\Property(
                                                property: 'account_status',
                                                type: 'string',
                                                enum: ['active', 'inactive'],
                                                example: 'active'
                                            ),
                                            new OA\Property(
                                                property: 'created_at',
                                                type: 'string',
                                                format: 'date-time'
                                            ),
                                            new OA\Property(
                                                property: 'roles',
                                                type: 'array',
                                                items: new OA\Items(
                                                    type: 'object',
                                                    properties: [
                                                        new OA\Property(
                                                            property: 'id',
                                                            type: 'integer',
                                                            example: 2
                                                        ),
                                                        new OA\Property(
                                                            property: 'name',
                                                            type: 'string',
                                                            example: 'doctor'
                                                        ),
                                                    ]
                                                )
                                            ),
                                        ]
                                    )
                                ),
                                new OA\Property(
                                    property: 'first_page_url',
                                    type: 'string',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'from',
                                    type: 'integer',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'last_page',
                                    type: 'integer',
                                    example: 3
                                ),
                                new OA\Property(
                                    property: 'last_page_url',
                                    type: 'string',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'next_page_url',
                                    type: 'string',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'path',
                                    type: 'string'
                                ),
                                new OA\Property(
                                    property: 'per_page',
                                    type: 'integer',
                                    example: 15
                                ),
                                new OA\Property(
                                    property: 'prev_page_url',
                                    type: 'string',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'to',
                                    type: 'integer',
                                    nullable: true
                                ),
                                new OA\Property(
                                    property: 'total',
                                    type: 'integer',
                                    example: 32
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'User does not have administrator privileges'
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed'
            ),
        ]
    )]
    public function staff(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:100'],
            'account_status' => [
                'nullable',
                'in:active,inactive',
            ],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $currentUser = $request->user();
        $isSuperAdmin = $currentUser->hasRole('super-admin');

        $query = User::query()
            ->where('approval_status', User::APPROVAL_APPROVED)
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'super-admin');
            })
            ->with('roles:id,name')
            ->select([
                'id',
                'name',
                'email',
                'approval_status',
                'account_status',
                'created_at',
            ]);

        // Ordinary admins cannot view admin accounts.
        if (!$isSuperAdmin) {
            $query->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            });
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['role'])) {
            $query->whereHas('roles', function ($query) use ($validated) {
                $query->where('name', $validated['role']);
            });
        }

        if (!empty($validated['account_status'])) {
            $query->where(
                'account_status',
                $validated['account_status']
            );
        }

        $staff = $query
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return $this->response(
            'Staff accounts retrieved successfully.',
            $staff
        );
    }



    #[OA\Put(
        path: '/v1/admin/staff/{id}/role',
        operationId: 'updateStaffRole',
        summary: 'Change a staff member role',
        description: 'Replaces the staff member current role with the selected role. Admins can assign ordinary staff roles. Only super-admins can assign the admin role. Super-admin accounts cannot be managed, and users cannot change their own roles.',
        tags: ['Staff Management'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID of the staff account',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 15
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['role'],
                properties: [
                    new OA\Property(
                        property: 'role',
                        type: 'string',
                        description: 'Existing role under the web guard',
                        example: 'nurse'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Staff role updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Staff role updated successfully.'
                        ),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'id',
                                    type: 'integer',
                                    example: 15
                                ),
                                new OA\Property(
                                    property: 'name',
                                    type: 'string',
                                    example: 'John Doe'
                                ),
                                new OA\Property(
                                    property: 'email',
                                    type: 'string',
                                    format: 'email',
                                    example: 'john@example.com'
                                ),
                                new OA\Property(
                                    property: 'approval_status',
                                    type: 'string',
                                    example: 'approved'
                                ),
                                new OA\Property(
                                    property: 'account_status',
                                    type: 'string',
                                    enum: ['active', 'inactive'],
                                    example: 'active'
                                ),
                                new OA\Property(
                                    property: 'roles',
                                    type: 'array',
                                    items: new OA\Items(type: 'string'),
                                    example: ['nurse']
                                ),
                                new OA\Property(
                                    property: 'permissions',
                                    type: 'array',
                                    items: new OA\Items(type: 'string'),
                                    example: []
                                ),
                                new OA\Property(
                                    property: 'practitioner',
                                    type: 'object',
                                    nullable: true
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Insufficient privileges, attempting to manage a super-admin, or attempting to change own role'
            ),
            new OA\Response(
                response: 404,
                description: 'Staff account not found'
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid role or account is not approved'
            ),
        ]
    )]
    public function updateRole(Request $request, int $id)
    {
        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
                Rule::notIn(['super-admin']),
            ],
        ]);

        $currentUser = $request->user();
        $isSuperAdmin = $currentUser->hasRole('super-admin');

        if ($currentUser->id === $id) {
            return response()->json([
                'message' => 'You cannot change your own role.',
            ], 403);
        }

        $user = User::with('roles')->findOrFail($id);

        if (!$user->isApproved()) {
            return response()->json([
                'message' => 'Only approved accounts can be managed.',
            ], 422);
        }

        if ($user->hasRole('super-admin')) {
            return response()->json([
                'message' => 'Super-admin accounts cannot be managed here.',
            ], 403);
        }

        if ($user->hasRole('admin') && !$isSuperAdmin) {
            return response()->json([
                'message' => 'Only a super-admin can manage administrator accounts.',
            ], 403);
        }

        if ($validated['role'] === 'admin' && !$isSuperAdmin) {
            return response()->json([
                'message' => 'Only a super-admin can assign the administrator role.',
            ], 403);
        }

        // Confirm that the role exists under the correct guard.
        $role = Role::query()
            ->where('name', $validated['role'])
            ->where('guard_name', 'web')
            ->first();

        if (!$role) {
            return response()->json([
                'message' => 'The selected role is invalid.',
            ], 422);
        }

        DB::transaction(function () use ($user, $role) {
            $user->syncRoles([$role]);
        });

        $user->load('roles');

        return $this->response(
            'Staff accounts retrieved successfully.',
            $user->profile
        );
    }



    #[OA\Post(
        path: '/v1/admin/staff/{id}/deactivate',
        operationId: 'deactivateStaffAccount',
        summary: 'Deactivate a staff account',
        description: 'Marks an approved staff account as inactive and revokes all its Sanctum access tokens. The account, assigned role and approval history are retained. Admins can deactivate ordinary staff; only super-admins can deactivate administrator accounts. Super-admin accounts cannot be deactivated through this endpoint.',
        tags: ['Staff Management'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID of the staff account',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 15
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Staff account deactivated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Staff account deactivated successfully.'
                        ),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'id',
                                    type: 'integer',
                                    example: 15
                                ),
                                new OA\Property(
                                    property: 'account_status',
                                    type: 'string',
                                    enum: ['inactive'],
                                    example: 'inactive'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Insufficient privileges, attempting to deactivate a super-admin, or attempting to deactivate own account'
            ),
            new OA\Response(
                response: 404,
                description: 'Staff account not found'
            ),
            new OA\Response(
                response: 409,
                description: 'Staff account is already inactive'
            ),
            new OA\Response(
                response: 422,
                description: 'Account is not approved'
            ),
        ]
    )]
    public function deactivate(Request $request, int $id)
    {
        $currentUser = $request->user();
        $isSuperAdmin = $currentUser->hasRole('super-admin');

        if ($currentUser->id === $id) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 403);
        }

        $user = User::with('roles')->findOrFail($id);

        if (!$user->isApproved()) {
            return response()->json([
                'message' => 'Only approved accounts can be deactivated.',
            ], 422);
        }

        if ($user->hasRole('super-admin')) {
            return response()->json([
                'message' => 'Super-admin accounts cannot be deactivated here.',
            ], 403);
        }

        if ($user->hasRole('admin') && !$isSuperAdmin) {
            return response()->json([
                'message' => 'Only a super-admin can deactivate administrator accounts.',
            ], 403);
        }

        if ($user->isInactive()) {
            return response()->json([
                'message' => 'This account is already inactive.',
            ], 409);
        }

        DB::transaction(function () use ($user) {
            $user->update([
                'account_status' => User::ACCOUNT_INACTIVE,
            ]);

            $user->tokens()->delete();
        });

        return $this->response(
            'Staff accounts retrieved successfully.',
            [$user->id, $user->account_status]
        );
    }



    #[OA\Post(
        path: '/v1/admin/staff/{id}/reactivate',
        operationId: 'reactivateStaffAccount',
        summary: 'Reactivate a staff account',
        description: 'Restores an inactive approved staff account by changing its account status to active. The existing assigned role and approval history are retained. Admins can reactivate ordinary staff; only super-admins can reactivate administrator accounts. Super-admin accounts cannot be managed through this endpoint.',
        tags: ['Staff Management'],
        security: [['BearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID of the staff account',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 15
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Staff account reactivated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Staff account reactivated successfully.'
                        ),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'id',
                                    type: 'integer',
                                    example: 15
                                ),
                                new OA\Property(
                                    property: 'account_status',
                                    type: 'string',
                                    enum: ['active'],
                                    example: 'active'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Insufficient privileges or attempting to manage a super-admin account'
            ),
            new OA\Response(
                response: 404,
                description: 'Staff account not found'
            ),
            new OA\Response(
                response: 409,
                description: 'Staff account is already active'
            ),
            new OA\Response(
                response: 422,
                description: 'Account is not approved'
            ),
        ]
    )]
    public function reactivate(Request $request, int $id)
    {
        $currentUser = $request->user();
        $isSuperAdmin = $currentUser->hasRole('super-admin');

        $user = User::with('roles')->findOrFail($id);

        if (!$user->isApproved()) {
            return response()->json([
                'message' => 'Only approved accounts can be reactivated.',
            ], 422);
        }

        if ($user->hasRole('super-admin')) {
            return response()->json([
                'message' => 'Super-admin accounts cannot be managed here.',
            ], 403);
        }

        if ($user->hasRole('admin') && !$isSuperAdmin) {
            return response()->json([
                'message' => 'Only a super-admin can manage administrator accounts.',
            ], 403);
        }

        if ($user->isActive()) {
            return response()->json([
                'message' => 'This account is already active.',
            ], 409);
        }

        $user->update([
            'account_status' => User::ACCOUNT_ACTIVE,
        ]);

        return $this->response(
            'Staff accounts retrieved successfully.',
            [$user->id, $user->account_status]
        );
    }
}
