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
}
