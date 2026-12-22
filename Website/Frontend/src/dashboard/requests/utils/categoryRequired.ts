/**
 * P1-31 (contract C3): the server asks for a category when the chosen department has
 * active categories. Returns true when the form may go, else the message to show.
 */
export function validateCategory(
  categoryCount: number,
  value: number | null | undefined,
  message: string,
): true | string {
  if (categoryCount === 0) return true;
  return value ? true : message;
}
