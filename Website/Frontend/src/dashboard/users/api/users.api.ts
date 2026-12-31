import HttpClient from "@/core/api/HttpClient";
import type { GeneralResponseType } from "@/core/types/types";
import type {
  CreateUserPayload,
  UpdateUserPayload,
  UserRights,
} from "../types/users.types";

class UsersApi extends HttpClient {
  constructor() {
    super("users");
  }

  createUser(payload: CreateUserPayload) {
    return this.post("", payload);
  }

  updateUser(id: string | number, payload: UpdateUserPayload) {
    return this.put(`/${id}`, payload);
  }
  updateUserStatus(id: string | number, status: number) {
    return this.patch(`/${id}/status`, { status });
  }
  unlockSignIn(id: string | number) {
    return this.post(`/${id}/unlock-sign-in`, {});
  }
  extraPermissions(id: string | number) {
    return this.get<GeneralResponseType<{ data: UserRights }>>(`/${id}/permissions`);
  }
  saveExtraPermissions(id: string | number, permission_names: string[], reason: string) {
    return this.put(`/${id}/permissions`, { permission_names, reason });
  }
}
const usersApi = new UsersApi();
export default usersApi;
