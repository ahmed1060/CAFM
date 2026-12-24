import { HStack } from "@chakra-ui/react";
import MainContent from "../components/layout/MainContent";
import Sidebar from "../components/layout/Sidebar/Sidebar";
import { useEffect } from "react";
import { useLocation } from "react-router";
import { useEnumCatalog } from "../hooks/useEnumCatalog";

const titles: Record<string, string> = {
  "/": "Dashboard",
  "/dashboard": "Dashboard",
  "/analytics": "Analytics",
  "/clients": "Clients",
  "/sites": "Sites",
  "/assets": "Assets",
  "/open-ppms": "Open PPMs",
  "/ppms": "PPMs",
  "/ppms/checklist": "PPMs Checklist",
  "/settings/general": "General Settings",
  "/settings/configuration": "Configuration",
  "/settings/departments": "Departments",
  "/roles": "Roles",
  "/safety": "Safety",
  "/safety/incidents": "Incidents",
  "/users": "Users",
  "/corrective-requests/pending_assignment": "Pending Assignment",
  "/corrective-requests/open_requests": "Open Requests",
  "/corrective-requests/inprogress": "In Progress",
  "/corrective-requests/pending_review": "Pending Review",
  "/corrective-requests/reassigned": "Reassigned",
  "/corrective-requests/on_hold": "On Hold",
  "/corrective-requests/closed": "Closed",
  "/corrective-requests/overdue": "Corrective Requests",
};

export default function MainLayout() {
  const location = useLocation();
  useEnumCatalog();

  useEffect(() => {
    const matchedRoute = Object.keys(titles).find(
      (path) =>
        location.pathname === path || location.pathname.startsWith(path + "/"),
    );


    document.title =
      titles[location.pathname] !== undefined
        ? "Tameer | " + titles[location.pathname]
        : matchedRoute
          ? "Tameer | " + titles[matchedRoute]
          : "Tameer";
  }, [location.pathname]);

  return (
    <HStack alignItems="flex-start" gap={0}>
      <Sidebar />
      <MainContent />
    </HStack>
  );
}
