/* eslint-disable react-refresh/only-export-components -- a route table with a small redirect component */
import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import { Navigate } from "react-router";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";

const GeneralSettengs = lazy(() => import("../pages/GeneralSettengs"));
const Settings = lazy(() => import("../pages/Settings"));
const SystemConfiguration = lazy(() => import("../pages/SystemConfiguration"));
const DepartmentsSettings = lazy(() => import("../pages/DepartmentsSettings"));

function SettingsIndexRedirect() {
  const { checkPermission } = usePermissions();

  // The first settings tab this user may open.
  const targetRoute = checkPermission("settings.general")
    ? "general"
    : checkPermission("settings.configuration")
      ? "configuration"
      : "departments";

  return <Navigate replace to={targetRoute} />;
}
export const settingsRoutes = [
  {
    path: "settings",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <Settings />
      </Suspense>
    ),
    permission: "settings.view",
    children: [
      {
        index: true,
        element: <SettingsIndexRedirect />,
      },
      {
        path: "general",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <GeneralSettengs />
          </Suspense>
        ),
        permission: "settings.general",
      },
      {
        path: "configuration",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <SystemConfiguration />
          </Suspense>
        ),
        permission: "settings.configuration",
      },
      {
        path: "departments",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <DepartmentsSettings />
          </Suspense>
        ),
        permission: "departments.view_list",
      },
    ],
  },
];
