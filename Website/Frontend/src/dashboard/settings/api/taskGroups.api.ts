import HttpClient from "@/core/api/HttpClient";

class ChecklistTaskGroupsApi extends HttpClient {
  constructor() {
    super("checklist-task-groups");
  }
}

const checklistTaskGroupsApi = new ChecklistTaskGroupsApi();
export default checklistTaskGroupsApi;
