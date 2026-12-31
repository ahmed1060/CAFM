import { useTranslation } from "react-i18next";

/** A role's name for people: "Site Manager", not "site_manager". A role someone added keeps its own words. */
export function useRoleLabel() {
  const { t } = useTranslation("roles");
  return (role: string | null | undefined) =>
    role ? t(`names.${role}`, { defaultValue: role.split("_").join(" ") }) : "- - -";
}
