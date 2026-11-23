import { Field, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useFormContext, Controller } from "react-hook-form";
import type { CreateWorkOrderInputs } from "../../types/requests.types";
import BaseMultipleImageUpload from "@/core/components/ui/form/BaseMultipleImageUpload";

export default function AddPhoto() {
  const { t } = useTranslation("requests");
  const { control } = useFormContext<CreateWorkOrderInputs>();

  return (
    <VStack w="full" alignItems="stretch">
      <Field.Root>
        <Field.Label>{t("corrective.create.form.photos")}</Field.Label>
      </Field.Root>

      <Controller
        control={control}
        name="photos"
        render={({ field }) => (
          <BaseMultipleImageUpload
            value={field.value || []}
            onChange={field.onChange}
            maxFiles={3}
          />
        )}
      />
    </VStack>
  );
}
