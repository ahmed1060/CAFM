import { Badge, Button, HStack, Text, VStack } from "@chakra-ui/react";
import { LuPencil, LuTrash2 } from "react-icons/lu";

interface TaskItemProps {
  index: number;
  name: string;
  description: string;
  required?: boolean;
  groupName?: string;
  onEdit?: () => void;
  onRemove?: () => void;
}

export default function TaskItem({
  index,
  name,
  description,
  required,
  groupName,
  onRemove,
  onEdit,
}: TaskItemProps) {
  return (
    <HStack
      w="full"
      gap="1"
      p="4"
      border="1px solid {colors.gray.200}"
      rounded="lg"
      pos="relative"
      alignItems="center"
    >
      <VStack w="full" alignItems="stretch">
        <HStack wrap="wrap" gap={2}>
          <Text fontWeight="medium" color="fg.muted">
            #{index}
          </Text>
          <Text fontWeight="medium">{name}</Text>
          {groupName && (
            <Badge variant="subtle" colorPalette="blue" size="sm">
              {groupName}
            </Badge>
          )}
          {required && <Badge colorPalette="red">Required</Badge>}
        </HStack>
        {description && (
          <Text fontSize="sm" color="fg.muted">
            {description}
          </Text>
        )}
      </VStack>
      <Button
        size="sm"
        colorPalette="blue"
        variant="subtle"
        type="button"
        aria-label="Edit task"
        onClick={onEdit}
      >
        <LuPencil />
      </Button>
      <Button
        size="sm"
        colorPalette="red"
        variant="subtle"
        type="button"
        onClick={onRemove}
        aria-label="Remove task"
      >
        <LuTrash2 />
      </Button>
    </HStack>
  );
}
