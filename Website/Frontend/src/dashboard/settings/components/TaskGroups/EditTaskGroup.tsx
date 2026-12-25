import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input } from "@chakra-ui/react";
import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { useUpdateTaskGroup } from "../../hooks/taskGroupsMutations";
import type { ChecklistTaskGroup } from "../../types/taskGroups.types";

interface EditTaskGroupProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  group: ChecklistTaskGroup | null;
}

interface FormValues {
  name: string;
  name_ar: string;
  order: number;
}

export default function EditTaskGroup({
  isOpen,
  setIsOpen,
  group,
}: EditTaskGroupProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useUpdateTaskGroup(group?.id || "");

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    defaultValues: {
      name: group?.name?.en || "",
      name_ar: group?.name?.ar || "",
      order: group?.order ?? 1,
    },
  });

  useEffect(() => {
    if (group) {
      reset({
        name: group.name?.en || "",
        name_ar: group.name?.ar || "",
        order: group.order ?? 1,
      });
    }
  }, [group, reset]);

  const onSubmit = (data: FormValues) => {
    if (!group?.id) return;

    const payload = {
      name: {
        en: data.name.trim(),
        ar: data.name_ar.trim(),
      },
      order: Number(data.order),
    };

    mutate(payload, {
      onSuccess: () => {
        setIsOpen(false);
        reset();
      },
    });
  };

  return (
    <BaseDialog
      title={t("settings:task_groups.edit_title", {
        defaultValue: "Edit Task Group",
      })}
      description={t("settings:task_groups.description", {
        defaultValue: "Modify the task group details.",
      })}
      open={isOpen}
      onOpenChange={(details) => {
        setIsOpen(details.open);
        reset();
      }}
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <Field.Root invalid={!!errors.name}>
          <Field.Label>
            {t("settings:task_groups.name_en", {
              defaultValue: "Group Name (English)",
            })}{" "}
            *
          </Field.Label>
          <Input
            variant="subtle"
            placeholder={t("settings:task_groups.placeholder_en", {
              defaultValue: "e.g. Safety Checks",
            })}
            type="text"
            {...register("name", {
              required: t("validation:required", { defaultValue: "Required" }),
            })}
          />
          {errors.name && (
            <Field.ErrorText>{errors.name.message}</Field.ErrorText>
          )}
        </Field.Root>

        <Field.Root invalid={!!errors.name_ar} mt={4}>
          <Field.Label>
            {t("settings:task_groups.name_ar", {
              defaultValue: "Group Name (Arabic)",
            })}{" "}
            *
          </Field.Label>
          <Input
            variant="subtle"
            placeholder={t("settings:task_groups.placeholder_ar", {
              defaultValue: "مثال: فحوصات السلامة",
            })}
            type="text"
            {...register("name_ar", {
              required: t("validation:required", { defaultValue: "Required" }),
            })}
          />
          {errors.name_ar && (
            <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
          )}
        </Field.Root>

        <Field.Root invalid={!!errors.order} mt={4}>
          <Field.Label>
            {t("settings:task_groups.order", {
              defaultValue: "Order",
            })}{" "}
            *
          </Field.Label>
          <Input
            variant="subtle"
            placeholder={t("settings:task_groups.placeholder_order", {
              defaultValue: "e.g. 1",
            })}
            type="number"
            {...register("order", {
              required: t("validation:required", { defaultValue: "Required" }),
              valueAsNumber: true,
              min: { value: 0, message: t("translation:form.not_negative") },
            })}
          />
          {errors.order && (
            <Field.ErrorText>{errors.order.message}</Field.ErrorText>
          )}
        </Field.Root>

        <HStack justifyContent="flex-end" gap={3} mt={6}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              setIsOpen(false);
              reset();
            }}
            disabled={isPending}
          >
            {t("settings:forms.common.cancel", { defaultValue: "Cancel" })}
          </Button>
          <Button
            type="submit"
            variant="solid"
            size="sm"
            loading={isPending}
            disabled={isPending}
          >
            {t("settings:forms.common.save", { defaultValue: "Save" })}
          </Button>
        </HStack>
      </form>
    </BaseDialog>
  );
}
