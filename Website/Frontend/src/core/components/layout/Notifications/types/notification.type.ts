export interface NotificationType {
  id: number;
  user_id: number;
  title: { en: string; ar: string };
  content: { en: string; ar: string };
  reference_id: number;
  reference_type: string;
  /** What the notification is about, so it can open it (P1-35, contract C5). */
  reference_kind?: string | null;
  status: number;
  is_global: boolean;
  read_at: string | null;
  created_at: string;
  updated_at: string;
  delivery_statuses: boolean[];

}


export interface MetaType {
  unread_count: number;
  total: number;
  unread_notifications_count: number;
}