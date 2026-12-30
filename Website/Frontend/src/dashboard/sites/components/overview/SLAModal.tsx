import { message } from "@/core/lib/zodMessage";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Button,
  HStack,
  Input,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import { zodResolver } from "@hookform/resolvers/zod";
import { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Controller, useForm } from "react-hook-form";
import * as z from "zod";
import { useAddSiteSLA, useUpdateSiteSLA } from "../../hooks/sitesMutations";
import type { SLAType } from "../../types/slas.types";
import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { slaPriorityOptions } from "../../utils/sites.constants";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

const slaSchema = z.object({
  department_id: z.coerce.number().min(1, message("form.required")),
  priority: z.coerce.number().min(1, message("form.required")),
  response_time_during_minutes: z.coerce
    .number()
    .min(0, message("form.not_negative")),
  resolution_time_during_minutes: z.coerce
    .number()
    .min(0, message("form.not_negative")),
  response_time_after_minutes: z.coerce
    .number()
    .min(0, message("form.not_negative")),
  resolution_time_after_minutes: z.coerce
    .number()
    .min(0, message("form.not_negative")),
});

type SLAFormValues = z.infer<typeof slaSchema>;

interface SLAModalProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  siteId: number;
  selectedSLA?: SLAType;
  defaultDepartmentId?: string;
  departmentOptions: BaseSelectOptionsType[];
}

export default function SLAModal({
  open,
  onOpenChange,
  siteId,
  selectedSLA,
  defaultDepartmentId,
  departmentOptions,
}: SLAModalProps) {
  const { t } = useTranslation("sites");
  const priorities = useEnumOptions(slaPriorityOptions);
  const { mutate: addSLA, isPending: isAddPending } = useAddSiteSLA();
  const { mutate: updateSLA, isPending: isUpdatePending } = useUpdateSiteSLA(
    selectedSLA?.id || "",
  );

  const isPending = isAddPending || isUpdatePending;

  const {
    register,
    handleSubmit,
    control,
    reset,
    formState: { errors },
  } = useForm<SLAFormValues>({
    resolver: zodResolver(slaSchema) as any,
    defaultValues: {
      department_id: 0,
      priority: 1,
      response_time_during_minutes: 0,
      resolution_time_during_minutes: 0,
      response_time_after_minutes: 0,
      resolution_time_after_minutes: 0,
    },
  });

  useEffect(() => {
    if (selectedSLA) {
      reset({
        department_id: selectedSLA.department_id ?? 0,
        priority: selectedSLA.priority,
        response_time_during_minutes: selectedSLA.response_time_during_minutes,
        resolution_time_during_minutes:
          selectedSLA.resolution_time_during_minutes,
        response_time_after_minutes: selectedSLA.response_time_after_minutes,
        resolution_time_after_minutes:
          selectedSLA.resolution_time_after_minutes,
      });
    } else {
      reset({
        department_id: defaultDepartmentId ? parseInt(defaultDepartmentId) : 0,
        priority: 1,
        response_time_during_minutes: 0,
        resolution_time_during_minutes: 0,
        response_time_after_minutes: 0,
        resolution_time_after_minutes: 0,
      });
    }
  }, [selectedSLA, reset, open, defaultDepartmentId]);

  const onSubmit = (values: SLAFormValues) => {
    const data = {
      ...values,
      site_id: siteId,
    };

    if (selectedSLA) {
      updateSLA(data, {
        onSuccess: () => {
          onOpenChange(false);
          reset();
        },
      });
    } else {
      addSLA(data, {
        onSuccess: () => {
          onOpenChange(false);
          reset();
        },
      });
    }
  };

  return (
    <BaseDialog
      open={open}
      onOpenChange={(e) => onOpenChange(e.open)}
      title={selectedSLA ? t("overview.sla_update_title") : t("overview.sla_add_title")}
      description={t("overview.sla_modal_description")}
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack gap="6" pt="4" alignItems="stretch">
          <SimpleGrid columns={2} gap="4">
            <Controller
              control={control}
              name="department_id"
              render={({ field }) => (
                <BaseField
                  label={t("overview.department")}
                  error={errors.department_id ? t("overview.department_required") : undefined}
                  invalid={!!errors.department_id}
                >
                  <BaseSelect
                    autoSelectSingle
                    options={departmentOptions}
                    placeholder={t("overview.select_department")}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => field.onChange(parseInt(e.value[0]))}
                  />
                </BaseField>
              )}
            />
            <Controller
              control={control}
              name="priority"
              render={({ field }) => (
                <BaseField
                  label={t("overview.priority")}
                  error={errors.priority?.message}
                  invalid={!!errors.priority}
                >
                  <BaseSelect
                    options={priorities}
                    placeholder={t("overview.select_priority", { defaultValue: "Select Priority" })}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => field.onChange(parseInt(e.value[0]))}
                  />
                </BaseField>
              )}
            />
          </SimpleGrid>

          <VStack alignItems="stretch" gap="4">
            <Text fontWeight="semibold" fontSize="sm">
              {t("overview.sla_during")}
            </Text>
            <SimpleGrid columns={2} gap="4">
              <BaseField
                label={t("overview.sla_response_min")}
                error={errors.response_time_during_minutes?.message}
              >
                <Input
                  type="number"
                  {...register("response_time_during_minutes")}
                />
              </BaseField>
              <BaseField
                label={t("overview.sla_resolution_min")}
                error={errors.resolution_time_during_minutes?.message}
              >
                <Input
                  type="number"
                  {...register("resolution_time_during_minutes")}
                />
              </BaseField>
            </SimpleGrid>
          </VStack>

          <VStack alignItems="stretch" gap="4">
            <Text fontWeight="semibold" fontSize="sm">
              {t("overview.sla_after")}
            </Text>
            <SimpleGrid columns={2} gap="4">
              <BaseField
                label={t("overview.sla_response_min")}
                error={errors.response_time_after_minutes?.message}
              >
                <Input
                  type="number"
                  {...register("response_time_after_minutes")}
                />
              </BaseField>
              <BaseField
                label={t("overview.sla_resolution_min")}
                error={errors.resolution_time_after_minutes?.message}
              >
                <Input
                  type="number"
                  {...register("resolution_time_after_minutes")}
                />
              </BaseField>
            </SimpleGrid>
          </VStack>

          <HStack pt="4" justifyContent="space-end">
            <Button
              variant="outline"
              onClick={() => onOpenChange(false)}
              disabled={isPending}
            >
              {t("translation:actions.cancel")}
            </Button>
            <Button type="submit" loading={isPending}>
              {selectedSLA ? t("overview.sla_update") : t("overview.sla_add")}
            </Button>
          </HStack>
        </VStack>
      </form>
    </BaseDialog>
  );
}
