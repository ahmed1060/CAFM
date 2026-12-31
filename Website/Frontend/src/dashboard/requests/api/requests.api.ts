import HttpClient from "@/core/api/HttpClient";
import type { CorrectiveRequestType } from "../types/requests.types";

// buildings api
class BuildingsApi extends HttpClient {
  constructor() {
    super("buildings");
  }

  getBuildings(data: CorrectiveRequestType | []) {
    return this.get("/", data);
  }
}

class FloorsApi extends HttpClient {
  constructor() {
    super("floors");
  }

  getFloors(data: CorrectiveRequestType | []) {
    return this.get("/", data);
  }
}

class UnitsApi extends HttpClient {
  constructor() {
    super("units");
  }

  getUnits(data: any) {
    return this.get("/", data);
  }
}

// Work orders api
class RequestsApi extends HttpClient {
  constructor() {
    super("corrective-work-orders");
  }

  assignTechnician(requestId: number | string, technicianId: number | string) {
    return this.post(`/${requestId}/assign`, {
      assigned_to: technicianId,
    });
  }

  reassignSameTechnician(requestId: number | string, remarks: string) {
    return this.post(`/${requestId}/reassign-same`, {
      remarks: remarks,
    });
  }

  // CC-25: move a request to another department while it waits for a technician
  changeDepartment(
    requestId: number | string,
    data: { department_id: number; department_category_id: number | null },
  ) {
    return this.put(`/${requestId}`, data);
  }

  createWorkOrder(data: CorrectiveRequestType | []) {
    return this.post("/", data);
  }
  // A9: the super admin only, with a reason
  deleteRequest(id: number | string, reason: string) {
    return this.delete(`/${id}`, { data: { reason } });
  }
  // close work order
  closeWorkOrder(id: number | string) {
    return this.post(`/${id}/close`);
  }
  // set on hold work order
  setOnHoldWorkOrder(
    id: number | string,
    remarks: { reason: string; remarks: string },
  ) {
    return this.post(`/${id}/set-on-hold`, remarks);
  }

  // start work order
  startWorkOrder(requestId: number | string) {
    return this.post(`/${requestId}/start`);
  }

  // complete work order
  completeWorkOrder(requestId: number | string, data: any) {
    return this.post(`/${requestId}/complete`, data);
  }
}

class WorkOrdersApi extends HttpClient {
  constructor() {
    super("work-orders");
  }
  // Re-open work order
  reopenWorkOrder(requestId: number | string) {
    return this.post(`/${requestId}/set-on-progress`);
  }
}

export const buildingsApi = new BuildingsApi();
export const floorsApi = new FloorsApi();
export const unitsApi = new UnitsApi();
export const requestsApi = new RequestsApi();
export const workOrdersApi = new WorkOrdersApi();

export default {
  buildingsApi,
  floorsApi,
  unitsApi,
  requestsApi,
  workOrdersApi,
};
