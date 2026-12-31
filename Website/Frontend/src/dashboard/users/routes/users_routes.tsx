import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const AddUser = lazy(() => import("../pages/AddUser"));
const EditUser = lazy(() => import("../pages/EditUser"));
const ViewUser = lazy(() => import("../pages/ViewUser"));
const ExtraPermissionsPage = lazy(() => import("../pages/ExtraPermissionsPage"));
const UsersPage = lazy(() => import("./../pages/UsersPage"));

export const usersRoutes = [
  {
    path: "users",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <UsersPage />
          </Suspense>
        ),
        permission: "users.view_list",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ViewUser />
          </Suspense>
        ),
        permission: "users.view_details",
      },
      {
        path: "add_user",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AddUser />
          </Suspense>
        ),
        permission: "users.create",
      },
      {
        path: ":id/edit_user",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditUser />
          </Suspense>
        ),
        permission: "users.edit",
      },
      {
        path: ":id/permissions",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ExtraPermissionsPage />
          </Suspense>
        ),
        permission: "users.view_details",
      },
    ],
  },
];
