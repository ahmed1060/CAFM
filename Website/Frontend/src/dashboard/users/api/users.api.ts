import HttpClient from "@/core/api/HttpClient";
import type {
  CreateUserPayload,
  UpdateUserPayload,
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
}
const usersApi = new UsersApi();
export default usersApi;
