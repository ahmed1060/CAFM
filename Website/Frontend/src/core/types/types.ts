export interface GeneralResponseType<T> {
  data: T;
  meta?: MetaType;
}
export interface MetaType {
  current_page: number;
  from: number;
  last_page: number;
  per_page: number;
  to: number;
  total: number;
}
