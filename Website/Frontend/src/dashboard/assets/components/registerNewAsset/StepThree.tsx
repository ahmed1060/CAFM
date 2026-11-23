import BaseField from "@/core/components/ui/form/BaseField";
import { useUploadMultipleMedia } from "@/dashboard/media/hooks/mediaQueries";
import { Text, VStack } from "@chakra-ui/react";
import { useFormContext } from "react-hook-form";
import type { GeneralResponseType } from "../../../../core/types/types";
import type { AssetFormValues } from "./RegisterNewAssetModal";
import { useTranslation } from "react-i18next";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import BaseMultipleImageUpload from "@/core/components/ui/form/BaseMultipleImageUpload";

export default function StepThree() {
  const { t } = useTranslation("assets");
  const {
    watch,
    setValue,
    formState: { errors },
  } = useFormContext<AssetFormValues>();
  const values = watch();
  const { mutateAsync: uploadMultipleMedia, isPending: isUploading } =
    useUploadMultipleMedia();

  const handleFileUpload = async (files: File[]) => {
    if (!files.length) return;

    const formData = new FormData();
    files.forEach((file) => formData.append("files[]", file));
    setValue("media_uploading", true);
    try {
      const data = await uploadMultipleMedia(formData);
      const response = data as GeneralResponseType<{ paths: string[] }>;
      const paths = response.data.paths.map((path) => {
        return {
          file_url: path,
        };
      });
      setValue("media", [...(values.media || []), ...paths], {
        shouldDirty: true,
      });
    } finally {
      setValue("media_uploading", false);
    }
  };

  return (
    <VStack alignItems="stretch" gap={6}>
      <VStack alignItems="stretch" gap={4}>
        <BaseField
          label={t("modals.form.asset_photos")}
          error={errors.media?.message}>
          <BaseMultipleImageUpload
            value={values.media?.map((m) => m.file_url) || []}
            onChange={(value) => {
              const media = value.map((v) => ({ file_url: v }));
              setValue("media", media, { shouldDirty: true });
            }}
            maxFiles={3}
          />
        </BaseField>

        <BaseField
          label={t("modals.form.asset_documents")}
          error={errors.media?.message}>
          <BaseFileUpload
            maxFiles={5}
            maxFileSize={1024 * 1024 * 10}
            onFileChange={(e) => handleFileUpload(e.acceptedFiles)}
            disabled={isUploading}
          />
        </BaseField>
      </VStack>

      {isUploading && (
        <Text fontSize="sm" color="fg.muted">
          {t("actions.uploading", "Uploading media...")}
        </Text>
      )}
    </VStack>
  );
}
