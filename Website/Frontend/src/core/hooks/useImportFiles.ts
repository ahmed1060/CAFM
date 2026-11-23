import { useMutation } from "@tanstack/react-query";
import Axios from "../api/API";

export function useExportFiles(
  apiUrl: string,
  defaultFileName?: string
) {
  return useMutation({
    mutationFn: async (
      params?: Record<string, any>
    ) => {
      const response = await Axios.get(apiUrl, {
        params,
        responseType: "blob",
      });

      const disposition =
        response.headers["content-disposition"];

      const filename = disposition
        ? disposition
            .split("filename=")[1]
            ?.replace(/"/g, "")
        : defaultFileName || "download.xlsx";

      const url =
        window.URL.createObjectURL(response.data);

      const link =
        document.createElement("a");

      link.href = url;
      link.download = filename;

      document.body.appendChild(link);

      link.click();

      document.body.removeChild(link);

      window.URL.revokeObjectURL(url);

      return response.data;
    },
  });
}