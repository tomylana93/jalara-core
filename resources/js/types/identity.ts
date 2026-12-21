export type UserStatus = 'active' | 'suspended' | 'deactivated';

export type RoleSummary = {
    id: string;
    name: string;
};

/** A role the form can offer; `assignable` is false when the actor cannot delegate it. */
export type RoleOption = RoleSummary & {
    assignable: boolean;
};

/** Mirrors `UserResource`; never carries credentials or secrets. */
export type UserRow = {
    id: string;
    name: string;
    email: string;
    status: UserStatus;
    email_verified: boolean;
    two_factor_enabled: boolean;
    roles: RoleSummary[];
    created_at: string | null;
};
