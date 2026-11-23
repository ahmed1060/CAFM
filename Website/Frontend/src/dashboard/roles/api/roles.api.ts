import HttpClient from "@/core/api/HttpClient";
import type { AssignRolePermissionsPayload } from "../types/roles.types";

class RolesApi extends HttpClient {
  constructor() {
    super("roles");
  }

  listRoles() {
    return this.get("");
  }

  getRolePermissions(roleId: string | number) {
    return this.get(`/${roleId}/permissions`);
  }

  assignRolePermissions(
    roleId: string | number,
    payload: AssignRolePermissionsPayload,
  ) {
    return this.put(`/${roleId}/permissions`, payload);
  }
}

const rolesApi = new RolesApi();
export default rolesApi;
