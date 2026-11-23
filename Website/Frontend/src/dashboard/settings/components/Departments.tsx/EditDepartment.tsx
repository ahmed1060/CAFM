import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { useEffect } from "react";
import { useUpdateDepartment } from "../../hooks/settingsMutations";

interface EditDepartmentProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  department: DepartmentsTypes | null;
}

export default function EditDepartment({
  isOpen,
  setIsOpen,
  department,
}: EditDepartmentProps) {
  const { mutate, isPending } = useUpdateDepartment(department?.id || "");

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name: department?.name["en"] || "",
      name_ar: department?.name["ar"] || "",
    },
  });

  useEffect(() => {
    if (department) {
      reset({ name: department.name["en"], name_ar: department.name["ar"] });
    }
  }, [department, reset]);

  const onSubmit = (data: { name: string; name_ar: string }) => {
    if (!department?.id) return;

    const payload = {
      name: {
        en: data.name,
        ar: data.name_ar,
      },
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
      title="Edit Department"
      description="Modify the department name."
      open={isOpen}
      onOpenChange={(details) => {
        setIsOpen(details.open);
        reset();
      }}
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <Field.Root invalid={!!errors.name}>
          <Field.Label>Department Name English *</Field.Label>
          <Input
            variant="subtle"
            placeholder="Enter Department Name"
            type="text"
            {...register("name", {
              required: "Department name in English is required",
            })}
          />
          {errors.name && (
            <Field.ErrorText>{errors.name.message}</Field.ErrorText>
          )}
        </Field.Root>
        <Field.Root invalid={!!errors.name_ar}>
          <Field.Label>Department Name Arabic *</Field.Label>
          <Input
            variant="subtle"
            placeholder="ادخل اسم القسم"
            type="text"
            {...register("name_ar", {
              required: "Department name in Arabic is required",
            })}
          />
          {errors.name_ar && (
            <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
          )}
        </Field.Root>
        <HStack justifyContent="flex-end" gap={3} mt={5}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              setIsOpen(false);
              reset();
            }}
          >
            Cancel
          </Button>
          <Button
            type="submit"
            variant="solid"
            size="sm"
            loading={isPending}
            disabled={isPending}
          >
            Update Department
          </Button>
        </HStack>
      </form>
    </BaseDialog>
  );
}
