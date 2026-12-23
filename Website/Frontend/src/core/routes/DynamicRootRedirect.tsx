import { Navigate } from "react-router";
import useSidebarItems from "../hooks/useSidebarItems";

// Sends the user to the first menu page they may open. The menu's own list (path and permission)
// is the one source, so the redirect never names a permission the menu doesn't (P1-22, FE-05).
export function DynamicRootRedirect() {
  const { itemsList } = useSidebarItems();

  const first = itemsList.find((item) => item.path);
  if (first) {
    return <Navigate to={`/${first.path}`} replace />;
  }

  return <Navigate to="/notfound" replace />;
}
