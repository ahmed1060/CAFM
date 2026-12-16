import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
const CreateWorkOrder = lazy(() => import("../pages/CreateWorkOrder"));
const ReAssign = lazy(() => import("../pages/ReAssign"));
import { Navigate } from "react-router";

const CorrectiveRequests = lazy(() => import("../pages/CorrectiveRequests"));
const CorrectiveDetails = lazy(() => import("../pages/CorrectiveDetails"));
const CorrectiveAssign = lazy(() => import("../pages/CorrectiveAssign"));


export const requestsRoutes = [
  {
    path: "/corrective-requests",
    children: [
      {
        index: true,
        element: <Navigate to="pending_assignment" replace />,
      },

      {
        path: "pending_assignment",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "open_requests",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "inprogress",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "pending_review",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "reassigned",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "on_hold",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      {
        path: "closed",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },
      
      {
        path: "overdue",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveRequests />
          </Suspense>
        ),
        permission: "corrective_requests.view_list",
      },

      {
        path: "create",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CreateWorkOrder />
          </Suspense>
        ),
        permission: "corrective_requests.create",
      },

      {
        path: ":id/assign",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveAssign />
          </Suspense>
        ),
        permission: "corrective_requests.assign",
      },
      {
        path: ":id/re-assign",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ReAssign />
          </Suspense>
        ),
        permission: "corrective_requests.assign",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CorrectiveDetails />
          </Suspense>
        ),
        permission: "corrective_requests.view_details",
      },
    ],
  },
];