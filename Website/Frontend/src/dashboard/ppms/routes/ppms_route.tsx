import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
const AddPPMChecklist = lazy(() => import("../pages/AddPPMChecklist"));

const Checklist = lazy(() => import("../pages/PPMChecklist"));
const OpenPPMS = lazy(() => import("../pages/OpenPPMS"));
const PPMs = lazy(() => import("../pages/PPMPlans"));
const AddPPMPlan = lazy(() => import("../pages/AddPPMPlan"));
const EditPPMPlan = lazy(() => import("../pages/EditPPMPlan"));
const PPMDetails = lazy(() => import("../pages/PPMDetails"));
const OppenPMView = lazy(() => import("../pages/OpenPPMView"));
const PPMAssign = lazy(() => import("../pages/PPMAssign"));
const ChecklistView = lazy(() => import("../pages/ChecklistView"));
const EditPPMChecklist = lazy(() => import("../pages/EditPPMChecklist"));
const CompletePPMTasks = lazy(() => import("../pages/CompletePPMTasks"));

export const ppmsRoutes = [
  {
    path: "ppms",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <PPMs />
          </Suspense>
        ),
        permission: "ppm.view_list",
      },
      {
        path: "add",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AddPPMPlan />
          </Suspense>
        ),
        permission: "ppm.create_plan",
      },
      {
        path: "edit/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditPPMPlan />
          </Suspense>
        ),
        permission: "ppm.create_plan",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <PPMDetails />
          </Suspense>
        ),
        permission: "ppm.view_details",
      },
      {
        path: "checklist",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <Checklist />
          </Suspense>
        ),
        permission: "ppm.view_list",
      },
      {
        path: "checklist/add",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AddPPMChecklist />
          </Suspense>
        ),
        permission: "ppm.create_plan",
      },
      {
        path: "checklist/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ChecklistView />
          </Suspense>
        ),
        permission: "ppm.view_details",
      },
      {
        path: "checklist/edit/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditPPMChecklist />
          </Suspense>
        ),
        permission: "ppm.create_plan",
      },
    ],
  },
  {
    path: "open-ppms",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <OpenPPMS />
          </Suspense>
        ),
        permission: "work_orders.view",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <OppenPMView />
          </Suspense>
        ),
        permission: "work_orders.view",
      },
      {
        path: "assign/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <PPMAssign />
          </Suspense>
        ),
        permission: "work_orders.assign",
      },
      {
        path: "assign",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <PPMAssign />
          </Suspense>
        ),
        permission: "work_orders.assign",
      },
      {
        path: ":id/complete-tasks",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CompletePPMTasks />
          </Suspense>
        ),
        permission: "work_orders.view",
      },
    ],
  },
];
