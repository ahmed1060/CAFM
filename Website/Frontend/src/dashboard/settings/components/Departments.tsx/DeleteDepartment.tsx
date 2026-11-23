import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { useDeleteDepartment } from "../../hooks/settingsMutations";

interface DeleteDepartmentProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  department: DepartmentsTypes | null;
}

export default function DeleteDepartment({
  isOpen,
  setIsOpen,
  department,
}: DeleteDepartmentProps) {
  const { mutate, isPending } = useDeleteDepartment(department?.id || "");

  const handleDelete = () => {
    if (!department?.id) return;
    mutate(undefined, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  return (
    <BaseDialog
      title="Delete Department"
      description="This action cannot be undone."
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}
    >
      <VStack align="stretch" gap={4}>
        <Text fontSize="sm">
          Are you sure you want to delete the department{" "}
          <Text as="span" fontWeight="bold">
            "{department?.name["en"]}"
          </Text>
          ? This will remove the department from the system.
        </Text>
        <HStack justifyContent="flex-end" gap={3}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => setIsOpen(false)}
            disabled={isPending}
          >
            Cancel
          </Button>
          <Button
            colorPalette="red"
            variant="solid"
            size="sm"
            onClick={handleDelete}
            loading={isPending}
            disabled={isPending}
          >
            Delete Department
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
