import { isAxiosError } from "axios";
import type { FieldValues, Path, UseFormSetError } from "react-hook-form";

// The API's error shape (Laravel): { message, errors?: { "field.path": ["message", ...] } }.
type ApiErrorBody = {
  message?: string;
  error_message?: string;
  errors?: Record<string, string[] | string>;
};

/** The HTTP status of a failed request, or undefined when no response came back (network, timeout). */
export function errorStatus(error: unknown): number | undefined {
  return isAxiosError(error) ? error.response?.status : undefined;
}

/** Laravel's per-field messages of a 422, keyed by field path ("email", "name.en"). */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!isAxiosError(error) || error.response?.status !== 422) return {};
  const body = error.response.data as ApiErrorBody | undefined;
  const result: Record<string, string> = {};
  for (const [field, messages] of Object.entries(body?.errors ?? {})) {
    const first = Array.isArray(messages) ? messages[0] : messages;
    if (first) result[field] = first;
  }
  return result;
}

/**
 * Puts a 422's messages on the form's own fields (P1-22, FE-09), so each one shows under its
 * field instead of only in a toast. Returns true when at least one field got a message.
 *
 *   mutate(values, { onError: (error) => applyServerErrors(error, setError) });
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
): boolean {
  const errors = fieldErrors(error);
  const fields = Object.keys(errors);
  fields.forEach((field, index) => {
    setError(field as Path<T>, { type: "server", message: errors[field] }, { shouldFocus: index === 0 });
  });
  return fields.length > 0;
}
