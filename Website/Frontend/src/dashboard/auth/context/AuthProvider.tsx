/* eslint-disable react-refresh/only-export-components -- a provider and its hook belong together */
import { createContext, useContext, type ReactNode } from "react";
import {
  useLoginMutation,
  useLogoutMutation,
  useUserQuery,
} from "../hooks/auth.hooks";
import type { LoginResponse, LoginVariables, User } from "../types/auth.types";
import type { UseMutationResult } from "@tanstack/react-query";

interface AuthContextType {
  user: User | undefined | null;
  permissions: string[] | undefined;
  isLoading: boolean;
  isAuthenticated: boolean;
  /** Why the signed-in user couldn't be read, if it failed. */
  userError: Error | null;
  login: UseMutationResult<LoginResponse, Error, LoginVariables>;
  logout: UseMutationResult<void, Error, void>;

}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: ReactNode }) => {
  const { data: user, isLoading: isUserLoading, error: userError } = useUserQuery();
  const loginMutation = useLoginMutation();
  const logoutMutation = useLogoutMutation();

  const value = {
    user,
    permissions: user?.data?.permissions,
    isLoading: isUserLoading,
    isAuthenticated: !!user,
    userError,
    login: loginMutation,
    logout: logoutMutation,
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
