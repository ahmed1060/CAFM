import { useMutation, useQueryClient } from "@tanstack/react-query";
import Axios from "@/core/api/API";
import { clearPendingToken, getPendingToken } from "../pendingToken";
import type { LoginResponse } from "../types/auth.types";

function postChallenge<Response>(path: string, data?: { code: string }) {
  return Axios.post<Response>(`/v1/auth${path}`, data, {
    headers: { Authorization: `Bearer ${getPendingToken()}` },
  });
}

export const useSendOtp = () => {
  return useMutation({ mutationFn: () => postChallenge("/2fa/send") });
};

export const useVerifyOtp = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ code }: { code: string }) =>
      postChallenge<LoginResponse["data"]>("/2fa/verify", { code }),
    onSuccess: ({ data }) => {
      clearPendingToken();
      localStorage.setItem("token", data.token);
      queryClient.setQueryData(["user"], { data: data.user });
      void queryClient.invalidateQueries({ queryKey: ["user"] });
    },
  });
};

export const useCancelOtp = () => {
  return useMutation({
    mutationFn: () => postChallenge("/logout"),
    onSettled: clearPendingToken,
  });
};
