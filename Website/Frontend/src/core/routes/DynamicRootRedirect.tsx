// components/DynamicRootRedirect.jsx
import { Navigate } from "react-router";
import { usePermissions } from "../hooks/usePermissions";

export function DynamicRootRedirect() {
  const { checkPermission } = usePermissions();

  // Define your app's main sections and their required permissions in order of priority
  const priorityRoutes = [
    { path: "/dashboard", permission: "dashboard.home.view" },
    { path: "/analytics", permission: "analytics.view" },
    { path: "/clients", permission: "companies.view_details" },
    { path: "/sites", permission: "sites.view_details" },
    { path: "/assets", permission: "assets.view_details" },
    { path: "/open-ppms", permission: "users.view_details" },
    { path: "/ppms", permission: "users.view_details" },
    { path: "/users", permission: "users.view_details" },
    { path: "/safety", permission: "work_permits.view_details" },
    { path: "/corrective-requests", permission: "view_details" },
    // Add other fallback paths in the order you want them checked
  ];

  // Find the first route the user is allowed to see
  const allowedRoute = priorityRoutes.find((route) =>
    checkPermission(route.permission),
  );

  // If they have access to a route, redirect them there
  if (allowedRoute) {
    return <Navigate to={allowedRoute.path} replace />;
  }

  // Absolute fallback if they have zero permissions to anything
  return <Navigate to="/notfound" replace />;
}
