import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseMultipleImageUpload from "@/core/components/ui/form/BaseMultipleImageUpload";
import { Box, Button, HStack, Icon, Textarea } from "@chakra-ui/react";
import { useState } from "react";
import { IoCheckmarkSharp } from "react-icons/io5";
import { Controller, type SubmitHandler, useForm } from "react-hook-form";
import { useCompleteWorkOrder } from "../hooks/requestsMutations";
import { useParams } from "react-router";
import { useTranslation } from "react-i18next";

interface Inputs {
  // The backend reads `notes` (P1-23, FRM-03): `note` was silently dropped.
  notes: string;
  photos: string[];
}

export default function CompeleteCorrective() {
  const [open, setOpen] = useState(false);
  const { id: requestId } = useParams();
  const { t } = useTranslation("requests");
  const { mutate: completeWorkOrder, isPending: isCompleting } =
    useCompleteWorkOrder();

  const {
    register,
    handleSubmit,
    control,
    reset,
    formState: { errors },
  } = useForm<Inputs>({
    mode: "onSubmit",
    reValidateMode: "onChange",
    defaultValues: {
      photos: [],
      notes: "",
    },
  });

  const onSubmit: SubmitHandler<Inputs> = (data) => {
    if (!requestId) return;
    completeWorkOrder(
      { requestId, data },
      {
        onSuccess: () => {
          reset();
          setOpen(false);
        },
      },
    );
  };

  return (
    <Box>
      <Button mt={3} onClick={() => setOpen(true)} size="sm">
        <Icon as={IoCheckmarkSharp} size="xs" />
        {t("corrective.details.actions.complete_order") || "Complete Order"}
      </Button>

      <BaseDialog
        open={open}
        onOpenChange={(details) => setOpen(details.open)}
        title={t("corrective.details.actions.complete_order") || "Complete Order"}>
        <form onSubmit={handleSubmit(onSubmit)}>
          {/* Attach photos */}
          <Controller
            name="photos"
            control={control}
            rules={{ required: t("corrective.complete.photo_required") }}
            render={({ field }) => (
              <BaseMultipleImageUpload
                value={field.value}
                onChange={field.onChange}
                label={t("corrective.complete.photos")}
                uploadingText={t("corrective.complete.uploading")}></BaseMultipleImageUpload>
            )}
          />

          {errors.photos && (
            <Box color="red.500" fontSize="sm" pt="2">
              {errors.photos.message}
            </Box>
          )}

          {/* Attach note */}
          <BaseField label={t("corrective.complete.note")} error={errors.notes?.message} pt="6">
            <Textarea
              {...register("notes", { required: t("corrective.complete.note_required") })}
              rows={4}
              bg={errors.notes ? "red.50" : "green.50"}
              placeholder={t("corrective.complete.note_placeholder")}
            />
          </BaseField>
          {/* Form Actions */}
          <HStack pt="4" justifyContent="space-between" w="full">
            <Button
              variant="outline"
              colorPalette="gray"
              onClick={() => setOpen(false)}>
              {t("translation:actions.cancel")}
            </Button>
            <Button type="submit" loading={isCompleting}>
              {t("translation:actions.submit")}
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </Box>
  );
}
