import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import { Button, HStack, Input, NativeSelect, Text, Textarea, VStack } from "@chakra-ui/react";
import { useForm, useWatch } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { usePpmHoldAction } from "../../hooks/ppmsMutations";
import { PPM_HOLD_REASONS, holdTimeBounds, localToIso } from "../../utils/ppmHold";

interface FormValues {
  reason_code: string;
  expected_until: string;
  remarks: string;
}

/** Put an open PPM on hold: a reason from the list, an expected end and remarks are all required (CC-23). */
export default function PpmHoldDialog({
  ppmId,
  open,
  onClose,
}: {
  ppmId: number | string;
  open: boolean;
  onClose: () => void;
}) {
  const { t } = useTranslation("ppms");
  const { mutate, isPending } = usePpmHoldAction(ppmId);
  const {
    register,
    handleSubmit,
    control,
    reset,
    formState: { errors },
  } = useForm<FormValues>({ defaultValues: { reason_code: "spare_part", expected_until: "", remarks: "" } });
  const bounds = holdTimeBounds();
  const reason = useWatch({ control, name: "reason_code" });

  const close = () => {
    reset();
    onClose();
  };

  const onSubmit = (values: FormValues) => {
    mutate(
      {
        action: "hold",
        data: { ...values, expected_until: localToIso(values.expected_until) },
      },
      { onSuccess: close },
    );
  };

  return (
    <BaseDialog open={open} title={t("hold.dialog.title")} onOpenChange={close} size="sm">
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack gap={4} align="stretch">
          <BaseField label={t("hold.dialog.reason")} required>
            <NativeSelect.Root>
              <NativeSelect.Field {...register("reason_code", { required: true })}>
                {PPM_HOLD_REASONS.map((code) => (
                  <option key={code} value={code}>
                    {t(`hold.reasons.${code}`)}
                  </option>
                ))}
              </NativeSelect.Field>
              <NativeSelect.Indicator />
            </NativeSelect.Root>
          </BaseField>

          <Text fontSize="sm" color={reason === "spare_part" ? "purple.600" : "orange.600"}>
            {reason === "spare_part" ? t("hold.dialog.stops_now") : t("hold.dialog.needs_approval")}
          </Text>

          <BaseField
            label={t("hold.dialog.expected_until")}
            error={errors.expected_until ? t("hold.dialog.expected_until_required") : undefined}
            required>
            <Input
              type="datetime-local"
              min={bounds.min}
              max={bounds.max}
              {...register("expected_until", { required: true })}
            />
          </BaseField>

          <BaseField
            label={t("hold.dialog.remarks")}
            error={errors.remarks ? t("hold.dialog.remarks_required") : undefined}
            required>
            <Textarea {...register("remarks", { required: true })} resize="vertical" minH="90px" />
          </BaseField>

          <HStack justify="flex-end">
            <Button variant="outline" onClick={close}>
              {t("hold.cancel")}
            </Button>
            <Button type="submit" colorPalette="purple" loading={isPending}>
              {t("hold.dialog.submit")}
            </Button>
          </HStack>
        </VStack>
      </form>
    </BaseDialog>
  );
}
