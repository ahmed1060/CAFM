import type { LocalizedString } from "./settings.types";

export interface ChecklistTaskGroup {
  id: number | string;
  name: LocalizedString;
  order?: number;
  created_at?: string;
  updated_at?: string;
  tasks_count?: number;
}

export interface CreateTaskGroupPayload {
  name: {
    en: string;
    ar: string;
  };
  order: number;
}

export interface UpdateTaskGroupPayload {
  name: {
    en: string;
    ar: string;
  };
  order: number;
}
