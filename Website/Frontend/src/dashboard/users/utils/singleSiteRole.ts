/**
 * P1-34 (INT-09): a technician or a client user works at one site only.
 * The server refuses more than one site for these roles.
 */
const SINGLE_SITE_ROLES = ["technician", "client_user"];

export function isSingleSiteRole(role?: string | null): boolean {
  return !!role && SINGLE_SITE_ROLES.includes(role);
}
