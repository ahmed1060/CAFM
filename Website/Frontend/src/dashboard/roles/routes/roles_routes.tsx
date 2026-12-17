import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const RolesPage = lazy(() => import("../pages/RolesPage"));
const AssignRolePermissionsPage = lazy(
  () => import("../pages/AssignRolePermissionsPage"),
);

export const rolesRoutes = [
  {
    path: "roles",
    permission: "roles.view_permissions",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <RolesPage />
          </Suspense>
        ),
        permission: "roles.view_permissions",
      },
      {
        path: ":roleId/permissions",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AssignRolePermissionsPage />
          </Suspense>
        ),
        permission: "roles.assign_permissions",
      },
    ],
  },
];
