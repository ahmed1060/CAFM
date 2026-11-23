import { useMutation } from "@tanstack/react-query";
import mediaApi from "../api/media.api";

export const useUploadMultipleMedia = () => {
  return useMutation({
    mutationFn: (data: FormData) => mediaApi.post("/upload-multiple", data),
  });
};
