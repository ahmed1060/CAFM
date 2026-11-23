import { createContext, useContext, type ReactNode } from "react";
import {
  useLoginMutation,
  useLogoutMutation,
  useUserQuery,
} from "../hooks/auth.hooks";
import type { LoginVariables, User } from "../types/auth.types";
import type { UseMutationResult } from "@tanstack/react-query";

interface AuthContextType {
  user: User | undefined | null;
  permissions: string[] | undefined;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: UseMutationResult<any, Error, LoginVariables>;
  logout: UseMutationResult<void, Error, void>;

  two_factor_verified: boolean;
  two_factor_required: boolean;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: ReactNode }) => {
  const { data: user, isLoading: isUserLoading } = useUserQuery();
  const loginMutation = useLoginMutation();
  const logoutMutation = useLogoutMutation();

  const value = {
    user,
    permissions: user?.data?.permissions,
    isLoading: isUserLoading,
    isAuthenticated: !!user,
    login: loginMutation,
    logout: logoutMutation,
    two_factor_verified: user?.data?.two_factor_verified ?? false,
    two_factor_required: user?.data?.current_site?.company?.two_factor_required ?? false,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
};
