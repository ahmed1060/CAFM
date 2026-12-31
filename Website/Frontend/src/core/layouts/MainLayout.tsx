import { HStack, SkipNavLink, VisuallyHidden } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import MainContent from "../components/layout/MainContent";
import Sidebar from "../components/layout/Sidebar/Sidebar";
import { useEffect } from "react";
import { useLocation } from "react-router";
import { useEnumCatalog } from "../hooks/useEnumCatalog";

/** The names are in translation.json, under "page_titles". */
const titles: Record<string, string> = {
  "/": "dashboard",
  "/dashboard": "dashboard",
  "/analytics": "analytics",
  "/clients": "clients",
  "/sites": "sites",
  "/assets": "assets",
  "/open-ppms": "open_ppms",
  "/ppms": "ppms",
  "/ppms/checklist": "ppms_checklist",
  "/settings/general": "general_settings",
  "/settings/asset-categories": "asset_categories",
  "/settings/task-groups": "task_groups",
  "/settings/departments": "departments",
  "/roles": "roles",
  "/safety": "safety",
  "/safety/incidents": "incidents",
  "/users": "users",
  "/corrective-requests/pending_assignment": "pending_assignment",
  "/corrective-requests/open_requests": "open_requests",
  "/corrective-requests/inprogress": "in_progress",
  "/corrective-requests/pending_review": "pending_review",
  "/corrective-requests/reassigned": "reassigned",
  "/corrective-requests/on_hold": "on_hold",
  "/corrective-requests/closed": "closed",
  "/corrective-requests/overdue": "corrective_requests",
  // Last, so that the lists above come first: the page of one request.
  "/corrective-requests": "corrective_requests",
};

export default function MainLayout() {
  const { t } = useTranslation();
  const location = useLocation();
  useEnumCatalog();

  const matchedRoute = Object.keys(titles).find(
    (path) =>
      location.pathname === path || location.pathname.startsWith(path + "/"),
  );
  const key = titles[location.pathname] ?? (matchedRoute && titles[matchedRoute]);
  const page = key ? t(`page_titles.${key}`) : "";

  useEffect(() => {
    document.title = page ? `Tameer | ${page}` : "Tameer";
  }, [page]);

  return (
    <HStack alignItems="flex-start" gap={0}>
      <SkipNavLink id="main">{t("a11y.skip_to_content")}</SkipNavLink>
      {/* Read out when the page changes: nothing else says so in a single-page app. */}
      <VisuallyHidden role="status">{page}</VisuallyHidden>
      <Sidebar />
      <MainContent />
    </HStack>
  );
}
