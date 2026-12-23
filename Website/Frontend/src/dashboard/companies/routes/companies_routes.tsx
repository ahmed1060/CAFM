import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const AddCompany = lazy(() => import("../pages/AddCompany"));
const Companies = lazy(() => import("../pages/Companies"));
const CompanyDetails = lazy(() => import("../pages/CompanyDetails"));
const EditCompany = lazy(() => import("../pages/EditCompany"));

export const companiesRoutes = [
  {
    path: "clients",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <Companies />
          </Suspense>
        ),
        permission: "companies.view_list",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <CompanyDetails />
          </Suspense>
        ),
        permission: "companies.view_details",
      },
      {
        path: "add",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AddCompany />
          </Suspense>
        ),
        permission: "companies.create",
      },
      {
        path: "edit/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditCompany />
          </Suspense>
        ),
        permission: "companies.edit",
      },
    ],
  },
];
