import { Navigate, Outlet, useLocation } from "react-router";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Center, Spinner } from "@chakra-ui/react";

const PublicRoute = () => {
  const {
    isAuthenticated,
    isLoading,
    two_factor_required,
    two_factor_verified,
  } = useAuth();
  const location = useLocation();

  const shouldVerify2FA = two_factor_required && !two_factor_verified;

  if (isLoading) {
    return (
      <Center h="100vh">
        <Spinner size="xl" />
      </Center>
    );
  }

  if (isAuthenticated) {
    if (shouldVerify2FA) {
      return location.pathname === "/verify-2fa" ? (
        <Outlet />
      ) : (
        <Navigate to="/verify-2fa" replace />
      );
    }
    return <Navigate to="/" replace />;
  } else {
    return <Outlet />;
  }
};

export default PublicRoute;
