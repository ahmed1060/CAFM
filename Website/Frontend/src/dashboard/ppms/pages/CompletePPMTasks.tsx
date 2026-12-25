import BaseCard from "@/core/components/ui/cards/BaseCard";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import BaseCheckbox from "@/core/components/ui/form/BaseCheckbox";
import {
  Badge,
  Box,
  Button,
  Card,
  CardBody,
  Container,
  HStack,
  Icon,
  Progress,
  Text,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router";
import { Controller, useForm } from "react-hook-form";
import { LuArrowLeft, LuInfo } from "react-icons/lu";
import { useGetOpenPPMWorkeOrders } from "../hooks/ppmsQueries";
import { useCompletePPMTasks } from "../hooks/ppmsMutations";

interface TaskInput {
  maintenance_task_id: number;
  completed: boolean;
  notes: string;
}

interface FormInputs {
  tasks: TaskInput[];
}

export default function CompletePPMTasks() {
  const { id: ppmId } = useParams();
  const navigate = useNavigate();
  const { t, i18n } = useTranslation("ppms");
  const lang = i18n.language as "en" | "ar";

  const { data: ppmTasksResponse, isLoading: isLoadingTasks } =
    useGetOpenPPMWorkeOrders(Number(ppmId));
  const workOrders = ppmTasksResponse?.data?.data || [];

  const { mutate: completeTasks, isPending: isSubmitting } =
    useCompletePPMTasks();

  const {
    control,
    register,
    handleSubmit,
    reset,
    watch,
    formState: { errors },
  } = useForm<FormInputs>({
    defaultValues: {
      tasks: [],
    },
  });

  useEffect(() => {
    if (workOrders.length > 0) {
      reset({
        tasks: workOrders.map((task) => ({
          maintenance_task_id: task.id,
          completed: task.completed === 1 || !!task.completed_at,
          notes: task.notes || "",
        })),
      });
    }
  }, [workOrders, reset]);

  const onSubmit = (data: FormInputs) => {
    completeTasks({
      ppmId: ppmId!,
      data: {
        tasks: data.tasks.map((task) => ({
          maintenance_task_id: task.maintenance_task_id,
          completed: task.completed,
          notes: task.notes || "",
        })),
      },
    });
  };

  const tasksState = watch("tasks") || [];

  // Calculate stats based on checked checkboxes in the form
  const total_items = workOrders.length;
  const completed_items = tasksState.filter((t) => t.completed).length;
  const required_items = workOrders.filter((t) => t.required).length;
  const required_completed = tasksState.filter((t) => {
    const original = workOrders.find((w) => w.id === t.maintenance_task_id);
    return original?.required && t.completed;
  }).length;

  const progress = total_items
    ? Math.round((completed_items / total_items) * 100)
    : 0;

  const allRequiredCompleted = required_completed === required_items;

  if (isLoadingTasks) {
    return <BaseLoader h="100vh" size="lg" />;
  }

  return (
    <Container fluid pb={10} py={4}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("view.complete_ppm") || "Complete Checklist"}
          description={t("checklist_view_header.description") || "Execute checklist tasks and submit report"}>
          <Button
            size="sm"
            variant="outline"
            onClick={() => navigate(`/open-ppms/${ppmId}`)}>
            <Icon as={LuArrowLeft} className="rtl-flip" />
            {t("view.back_to_open_ppms") || "Back"}
          </Button>
        </TopBar>

        {/* Progress card */}
        <BaseCard w="full" rounded="xl">
          <VStack w="full" alignItems="start" gap={2}>
            <Text fontSize="sm" color="gray.600" fontWeight="medium">
              {t("view.checklist_progress")}
            </Text>
            <HStack w="full" justifyContent="space-between" fontSize="2xl" fontWeight="bold">
              <Text>
                {t("view.items_completed", {
                  count: completed_items,
                  total: total_items,
                }) || `${completed_items}/${total_items} items completed`}
              </Text>
              <Text fontSize="3xl" color="brand.700">
                {progress}%
              </Text>
            </HStack>
            <Text fontSize="sm" color="gray.600">
              {t("view.required_items", {
                count: required_completed,
                total: required_items,
              }) || `Required ${required_completed}/${required_items}`}
            </Text>
            <Progress.Root w="full" rounded="full" value={progress}>
              <Progress.Track rounded="full" height="12px" bg="gray.200">
                <Progress.Range rounded="full" bg="brand.600" />
              </Progress.Track>
              {!allRequiredCompleted && (
                <Progress.Label mt="2" fontWeight="normal" color="red.600">
                  <Icon as={LuInfo} />{" "}
                  {t("view.all_required_items_must_be_completed") ||
                    "All required items must be completed before submitting"}
                </Progress.Label>
              )}
            </Progress.Root>
          </VStack>
        </BaseCard>

        {/* Form container */}
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack gap={4} alignItems="stretch" w="full">
            {workOrders.map((item, index) => {
              // const itemStatus = item.required ? t("complete.required") : t("complete.optional");
              const taskName = item.name?.[lang] || item.name?.en || "";
              const hasError = !!errors.tasks?.[index]?.completed;

              return (
                <Card.Root
                  key={item.id}
                  w="full"
                  variant="elevated"
                  bg={hasError ? "red.50" : "bg.panel"}
                  border="1px solid"
                  borderColor={hasError ? "red.300" : "border.subtle"}>
                  <CardBody p={6}>
                    <VStack gap={4} alignItems="stretch">
                      <HStack justifyContent="space-between" alignItems="start">
                        <HStack alignItems="start" gap={3}>
                          <Box pt={1}>
                            <Controller
                              control={control}
                              name={`tasks.${index}.completed`}
                              rules={{
                                validate: (val) =>
                                  !item.required ||
                                  val ||
                                  t("complete.task_required"),
                              }}
                              render={({ field }) => (
                                <BaseCheckbox
                                  checked={field.value}
                                  onCheckedChange={(details) =>
                                    field.onChange(details.checked)
                                  }
                                />
                              )}
                            />
                          </Box>
                          <VStack alignItems="start" gap={1}>
                            <HStack>
                              <Text fontWeight="semibold" color="gray.500">
                                #{item.id}
                              </Text>
                              <Text fontWeight="semibold" fontSize="sm">
                                {taskName}
                              </Text>
                            </HStack>
                            {item.description && (
                              <Text fontSize="xs" color="fg.muted">
                                {item.description}
                              </Text>
                            )}
                          </VStack>
                        </HStack>

                        <Badge
                          variant="subtle"
                          colorPalette={item.required ? "red" : "blue"}
                          px={1.5}
                          py={0.5}>
                          {item.required ? t("complete.required") : t("complete.optional")}
                        </Badge>
                      </HStack>

                      {/* Error message */}
                      {hasError && (
                        <Text color="red.500" fontSize="xs">
                          {errors.tasks?.[index]?.completed?.message}
                        </Text>
                      )}

                      {/* Notes area */}
                      <Box>
                        <Text fontSize="xs" color="gray.500" pb={1}>
                          {t("complete.notes")}
                        </Text>
                        <Textarea
                          {...register(`tasks.${index}.notes`)}
                          placeholder={t("complete.notes_placeholder")}
                          rows={2}
                          size="sm"
                        />
                      </Box>
                    </VStack>
                  </CardBody>
                </Card.Root>
              );
            })}

            {/* Submit section */}
            <HStack pt="6" justifyContent="flex-end" gap={4}>
              <Button
                variant="outline"
                colorPalette="gray"
                onClick={() => navigate(`/open-ppms/${ppmId}`)}>
                {t("translation:actions.cancel")}
              </Button>
              <Button
                type="submit"
                colorPalette="brand"
                loading={isSubmitting}
                disabled={!allRequiredCompleted}>
                {t("translation:actions.submit")}
              </Button>
            </HStack>
          </VStack>
        </form>
      </VStack>
    </Container>
  );
}
