import HttpClient from "@/core/api/HttpClient";
import type {
  LoginResponse,
  LoginVariables,
  UpdateProfileVariables,
  ChangePasswordVariables,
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
    const res = await this.get<UserResponse>("/profile");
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
}

export const authApi = new AuthApi();
