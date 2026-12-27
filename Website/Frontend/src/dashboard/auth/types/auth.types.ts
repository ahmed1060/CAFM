import type { SiteType } from "@/dashboard/sites/types/sites.types";

export interface User {
  id: number;
  first_name: string;
  middle_name?: string;
  last_name: string;
  full_name: string;
  email: string;
  phone: string;
  roles: number[];
  role: string;
  site: SiteType | null;
  current_site_id?: number;
  current_site?: SiteType | null;
  permissions: string[];
  data?: User;
  two_factor_verified: boolean;
}
export interface UserResponse {
  data: User;
}

export interface LoginVariables {
  email: string;
  password: string;
  /** Keep this sign-in for 30 days instead of 7. */
  remember?: boolean;
}

export interface LoginResponse {
  data: {
    message: string;
    token: string;
    two_factor_required: boolean;
    user: User;
  };
}

export interface UpdateProfileVariables {
  name: string;
  email: string;
  phone: string;
}

export interface ChangePasswordVariables {
  current_password: string;
  password: string;
  password_confirmation: string;
}

export interface ForgotPasswordVariables {
  email: string;
}

export interface ResetPasswordVariables {
  email: string;
  reset_token: string;
  password: string;
  password_confirmation: string;
}
