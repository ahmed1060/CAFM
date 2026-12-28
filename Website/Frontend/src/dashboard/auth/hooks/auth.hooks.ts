import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { authApi } from "../api/auth.api";
import { isServerUnavailable } from "@/core/utils/loadError";
import { clearPendingToken, setPendingToken } from "../pendingToken";
import { disconnectEcho } from "@/core/websocket/echoClient";
import type {
  ChangePasswordVariables,
  ForgotPasswordVariables,
  LoginVariables,
  ResetPasswordVariables,
  UpdateProfileVariables,
} from "../types/auth.types";

export const useLoginMutation = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (variables: LoginVariables) => authApi.login(variables),
    onSuccess: (data) => {
      if (data.data.two_factor_required) {
        localStorage.removeItem("token");
        setPendingToken(data.data.token);
        queryClient.setQueryData(["user"], null);
        return;
      }

      clearPendingToken();
      localStorage.setItem("token", data.data.token);
      queryClient.setQueryData(["user"], { data: data.data.user });
    },
  });
};

export const useLogoutMutation = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => authApi.logout(),
    // Even when the server call fails, nothing of this user stays in the browser (P1-22, FE-03):
    // the token, every cached query (the next user would see this one's data) and the
    // websocket connection with its private channels.
    onSettled: () => {
      localStorage.removeItem("token");
      queryClient.clear();
      disconnectEcho();
    },
  });
};

export const useUserQuery = () => {
  return useQuery({
    queryKey: ["user"],
    queryFn: () => authApi.me(),
    retry: false,
    enabled: !!localStorage.getItem("token"),
    // While the server is down the page asks again by itself, and opens once it is back.
    refetchInterval: ({ state }) => (!state.data && isServerUnavailable(state.error) ? 15_000 : false),
  });
};

export const useUpdateProfileMutation = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (variables: UpdateProfileVariables) =>
      authApi.updateProfile(variables),
    onSuccess: () => {
      // Refresh user data from GET /profile
      queryClient.invalidateQueries({ queryKey: ["user"] });
    },
  });
};

export const useChangePasswordMutation = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (variables: ChangePasswordVariables) =>
      authApi.changePassword(variables),
    onSuccess: () => {
      // Password change usually doesn't change user; refresh cached user if present.
      queryClient.invalidateQueries({ queryKey: ["user"] });
    },
  });
};

export const useForgotPasswordMutation = () =>
  useMutation({
    mutationFn: (variables: ForgotPasswordVariables) =>
      authApi.forgotPassword(variables),
  });

export const useResetPasswordMutation = () =>
  useMutation({
    mutationFn: (variables: ResetPasswordVariables) =>
      authApi.resetPassword(variables),
  });
