import { Badge, Card, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { FiCheckSquare, FiSquare, FiClock } from "react-icons/fi";
import { RiCheckboxCircleLine } from "react-icons/ri";
import { useTranslation } from "react-i18next";
import { listBoxVariant } from "../../utils/ppms.constants";
import { getLocalizedText, type Lang } from "./groupTasks";
import type { WorkOrderTasksType } from "../../types/ppms.types";
import { formatDateTime } from "@/core/utils/dateTime";

type Props = { task: WorkOrderTasksType; lang: Lang; order: number };

export default function PPMTaskItem({ task, lang, order }: Props) {
  const { t } = useTranslation("ppms");

  const isCompleted = Boolean(task.completed_at || task.completed);
  // Who ticked it and when, on this order. updated_at is the checklist task's own date.
  const doneBy = [task.completed_by_user?.first_name, task.completed_by_user?.last_name]
    .filter(Boolean)
    .join(" ");
  const kind = task.required ? "required" : "optional";
  const variant = listBoxVariant.find(
    (v) => v.status === (isCompleted ? "completed" : kind),
  );

  return (
    <Card.Root
      w="full"
      userSelect="none"
      variant="elevated"
      bg={`${variant?.bg}.50`}
      border="1px solid"
      borderColor={`${variant?.borderColor}.300`}>
      <Card.Body p={4}>
        <HStack justify="space-between" align="start">
          <HStack align="start" gap={3}>
            <Icon
              mt={0.5}
              color={isCompleted ? "green.500" : "gray.500"}
              as={isCompleted ? FiCheckSquare : FiSquare}
            />
            <VStack align="start" gap={1}>
              <HStack gap={2}>
                <Text fontWeight="semibold" color="gray.500">
                  #{order + 1}
                </Text>
                <Text
                  fontWeight="semibold"
                  fontSize="sm"
                  textDecor={isCompleted ? "line-through" : "none"}
                  color={isCompleted ? "gray.500" : "gray.900"}>
                  {getLocalizedText(task.name, lang)}
                </Text>
              </HStack>

              {task.description && (
                <Text fontSize="xs" color="gray.500">
                  {task.description}
                </Text>
              )}

              {isCompleted && (
                <HStack gap={4} fontSize="xs" color="gray.500">
                  <HStack gap={1}>
                    <Icon
                      color="green.500"
                      size="xs"
                      as={RiCheckboxCircleLine}
                    />
                    <Text>
                      {doneBy ? t("view.completed_by", { name: doneBy }) : t("open_ppms_stats.completed")}
                    </Text>
                  </HStack>
                  {task.completed_at && (
                    <HStack gap={1}>
                      <Icon as={FiClock} />
                      <Text><bdi dir="ltr">{formatDateTime(task.completed_at)}</bdi></Text>
                    </HStack>
                  )}
                </HStack>
              )}
            </VStack>
          </HStack>

          <Badge
            variant="subtle"
            colorPalette={kind === "required" ? "red" : "blue"}>
            {t(`tasks.${kind}`, { defaultValue: kind })}
          </Badge>
        </HStack>
      </Card.Body>
    </Card.Root>
  );
}
