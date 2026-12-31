import { createBrowserRouter, Outlet } from "react-router";
import { companiesRoutes } from "@/dashboard/companies/routes/companies_routes";
import { assetsRoutes } from "@/dashboard/assets/routes/assets_routes";
import { ppmsRoutes } from "@/dashboard/ppms/routes/ppms_route";
import { settingsRoutes } from "@/dashboard/settings/routes/settings_routes";
import { sitesRoutes } from "@/dashboard/sites/routes/sites_routes";
import { safetyRoutes } from "@/dashboard/safety/routes/safety_routes";
import { usersRoutes } from "@/dashboard/users/routes/users_routes";
import { activityLogRoutes } from "@/dashboard/activityLog/routes/activity_log_routes";
import { rolesRoutes } from "@/dashboard/roles/routes/roles_routes";
import { requestsRoutes } from "@/dashboard/requests/routes/requestes_routes";
import { dashboardRoutes } from "@/dashboard/reports/dashboard/routes/dashboard_routes";
import { analyticsRoutes } from "@/dashboard/reports/analytics/routes/analytics_routes";
import { DynamicRootRedirect } from "./DynamicRootRedirect";
import MainLayout from "../layouts/MainLayout";
import LoginPage from "@/dashboard/auth/pages/LoginPage";
import OTPPage from "@/dashboard/auth/pages/OTPPage";
import ForgotPasswordPage from "@/dashboard/auth/pages/ForgotPasswordPage";
import PasswordLayout from "@/dashboard/auth/pages/PasswordLayout";
import ResetPasswordPage from "@/dashboard/auth/pages/ResetPasswordPage";
import ProtectedRoute from "./ProtectedRoutes";
import PublicRoute from "./PublicRoutes";
import NotFound from "../components/ui/NotFound";
import RouteError from "./RouteError";

const protectedRoutes = [
  {
    path: "/",
    element: <DynamicRootRedirect />,
  },
  {
    path: "/notfound",
    element: <NotFound />,
  },

  ...companiesRoutes,
  ...usersRoutes,
  ...rolesRoutes,
  ...activityLogRoutes,
  ...settingsRoutes,
  ...assetsRoutes,
  ...ppmsRoutes,
  ...sitesRoutes,
  ...safetyRoutes,
  ...requestsRoutes,
  ...dashboardRoutes,
  ...analyticsRoutes,
];

const router = createBrowserRouter([
  {
    // Not under PublicRoute: the emailed link opens even where someone is signed in.
    // The server builds it (config app.frontend_reset_password_path).
    element: <PasswordLayout />,
    errorElement: <RouteError />,
    children: [
      { path: "/forgot-password", element: <ForgotPasswordPage /> },
      { path: "/reset-password", element: <ResetPasswordPage /> },
    ],
  },
  {
    element: <PublicRoute />,
    errorElement: <RouteError />,
    children: [
      {
        path: "/login",
        element: <LoginPage />,
      },
      {
        path: "/verify-2fa",
        element: <OTPPage />,
      },
    ],
  },
  {
    element: <ProtectedRoute routes={protectedRoutes} />,
    errorElement: <RouteError />,
    children: [
      {
        element: <MainLayout />,
        children: [
          {
            // A failing page shows RouteError inside the layout, so the sidebar stays (FE-06).
            element: <Outlet />,
            errorElement: <RouteError />,
            children: protectedRoutes,
          },
        ],
      },
    ],
  },
  {
    path: "*",
    element: <NotFound />,
  },
]);

export default router;
