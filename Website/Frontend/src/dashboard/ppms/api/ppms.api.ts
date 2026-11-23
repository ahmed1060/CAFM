import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { OpenPPMSparePartPayload } from "@/dashboard/ppms/types/ppms.types";
import type { AxiosRequestConfig } from "axios";

class OpenPpmsApi extends HttpClient {
  constructor() {
    super("open-ppms");
  }

  exportOpenPpms(params?: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
    });
  }

  finishOpenPPM(ppmId: number | string, data: any) {
    return this.post(`/${ppmId}/complete`, data);
  }
}

class PpmsApi extends HttpClient {
  constructor() {
    super("ppm-plans");
  }

  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  importPpmPlans(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }

  exportPpmPlans(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
    });
  }

  renew(id: string | number) {
    return this.post(`/${id}/renew`, {});
  }
}

class ChecklistApi extends HttpClient {
  constructor() {
    super("checklists");
  }

  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  importChecklist(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }

  exportChecklists(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
    });
  }
}
class OpenWorkOrdersApi extends HttpClient {
  constructor() {
    super("work-orders");
  }

  assignTechnician(requestId: number | string, technicianId: number | string) {
    return this.post(`/${requestId}/assign`, {
      assigned_to: technicianId,
    });
  }

  getSpareParts(workOrderId: number | string) {
    return this.get(`/${workOrderId}/spare-parts`);
  }

  createSparePart(workOrderId: number | string, data: OpenPPMSparePartPayload) {
    return this.post(`/${workOrderId}/spare-parts`, data);
  }

  completeTasks(ppmId: number | string, data: any) {
    return this.post(`/${ppmId}/tasks/complete`, data);
  }
}

class SparePartsApi extends HttpClient {
  constructor() {
    super("spare-parts");
  }

  updateSparePart(id: number | string, data: OpenPPMSparePartPayload) {
    return this.patch(`/${id}`, data);
  }

  deleteSparePart(id: number | string) {
    return this.delete(`/${id}`);
  }
}

class MaintenanceTasksApi extends HttpClient {
  constructor() {
    super("maintenance-tasks");
  }

  getTemplate(params?: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  importTasks(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}

export const openPpmsApi = new OpenPpmsApi();
export const ppmsApi = new PpmsApi();
export const checklistApi = new ChecklistApi();
export const openWorkOrdersApi = new OpenWorkOrdersApi();
export const sparePartsApi = new SparePartsApi();
export const maintenanceTasksApi = new MaintenanceTasksApi();

export default openPpmsApi;
