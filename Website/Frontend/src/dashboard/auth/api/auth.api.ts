import HttpClient from "@/core/api/HttpClient";
import type {
  LoginResponse,
  LoginVariables,
  UpdateProfileVariables,
  ChangePasswordVariables,
  ForgotPasswordVariables,
  ResetPasswordVariables,
  UserResponse,
  User,
} from "../types/auth.types";

class AuthApi extends HttpClient {
  constructor() {
    super("auth");
  }

  async login(variables: LoginVariables) {
    return this.post<LoginVariables, LoginResponse>("/login", variables);
  }

  async logout() {
    return this.post<void, void>("/logout");
  }

  async me(): Promise<User> {
    const res = await this.get<UserResponse>("/profile", undefined, { showsOutage: true });
    return res.data;
  }

  async updateProfile(variables: UpdateProfileVariables) {
    // POST/PATCH method depends on backend; using PATCH for partial updates.
    return this.put<UpdateProfileVariables, unknown>("/profile", variables);
  }

  async changePassword(variables: ChangePasswordVariables) {
    return this.post<ChangePasswordVariables, unknown>(
      "/change-password",
      variables,
    );
  }

  // The two password pages say the result themselves, in the reader's language: no toasts.
  async forgotPassword(variables: ForgotPasswordVariables) {
    return this.post<ForgotPasswordVariables, unknown>("/forgot-password", variables, {
      quiet: true,
      showsErrors: true,
    });
  }

  async resetPassword(variables: ResetPasswordVariables) {
    return this.post<ResetPasswordVariables, unknown>("/reset-password", variables, {
      quiet: true,
      showsErrors: true,
    });
  }
}

export const authApi = new AuthApi();
