import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseMultipleImageUpload from "@/core/components/ui/form/BaseMultipleImageUpload";
import { Box, Button, HStack, Icon, Textarea } from "@chakra-ui/react";
import { useState } from "react";
import { IoCheckmarkSharp } from "react-icons/io5";
import { Controller, type SubmitHandler, useForm } from "react-hook-form";
import { useParams } from "react-router";
import { useTranslation } from "react-i18next";
import { useFinishPPMTasks } from "../hooks/ppmsMutations";

interface Inputs {
  notes: string;
  photos: string[];
}

export default function FinshOpenPPM() {
  const [open, setOpen] = useState(false);
  const { id: requestId } = useParams();
  const { t } = useTranslation("ppms");
  const { mutate: finishPPMTasks, isPending: isFinishing } =
    useFinishPPMTasks();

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
    finishPPMTasks(
      { ppmId: requestId, data },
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
        {t("view.finish_ppm") || "Finish PPM"}
      </Button>

      <BaseDialog
        open={open}
        onOpenChange={(details) => setOpen(details.open)}
        title="Compelete Order">
        <form onSubmit={handleSubmit(onSubmit)}>
          {/* Attach images */}
          <Controller
            name="photos"
            control={control}
            rules={{ required: "Please add at least one photo" }}
            render={({ field }) => (
              <BaseMultipleImageUpload
                value={field.value}
                onChange={field.onChange}
                label="Add Photos"
                uploadingText="Images uploading..."></BaseMultipleImageUpload>
            )}
          />

          {errors.photos && (
            <Box color="red.500" fontSize="sm" pt="2">
              {errors.photos.message}
            </Box>
          )}

          {/* Attach notes */}
          <BaseField label="Add notes" error={errors.notes?.message} pt="6">
            <Textarea
              {...register("notes", { required: "notes is required" })}
              rows={4}
              bg={errors.notes ? "red.50" : "green.50"}
              placeholder="Add your notes here..."
            />
          </BaseField>
          {/* Form Actions */}
          <HStack pt="4" justifyContent="space-between" w="full">
            <Button
              variant="outline"
              colorPalette="gray"
              onClick={() => setOpen(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={isFinishing}>
              Submit
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </Box>
  );
}
