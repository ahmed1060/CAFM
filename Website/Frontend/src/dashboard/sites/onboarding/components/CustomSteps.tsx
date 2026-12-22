import {
  Box,
  HStack,
  VStack,
  Text,
  Icon,
  Circle,
} from "@chakra-ui/react";
import React from "react";
import { LuCheck } from "react-icons/lu";
import { keyboardClick } from "@/core/utils/a11y";

interface Step {
  title: string;
  icon: React.ElementType;
}

interface CustomStepsProps {
  steps: Step[];
  currentStep: number;
  onStepChange: (index: number) => void;
}

export default function CustomSteps({
  steps,
  currentStep,
  onStepChange,
}: CustomStepsProps) {
  return (
    <Box w="full" py={4} px={2} overflow="scroll">
      <HStack gap={0} justify="space-between" align="center">
        {steps.map((step, index) => {
          const isActive = index === currentStep;
          const isCompleted = index < currentStep;

          return (
            <React.Fragment key={index}>
              <VStack
                gap={2}
                cursor="pointer"
                {...keyboardClick} onClick={() => onStepChange(index)}
                minW="80px"
                flexShrink={0}
              >
                <Circle
                  size="60px"
                  bg={
                    isCompleted ? "teal.600" : isActive ? "white" : "gray.100"
                  }
                  border="2px solid"
                  borderColor={
                    isCompleted
                      ? "teal.600"
                      : isActive
                        ? "teal.500"
                        : "transparent"
                  }
                  color={
                    isCompleted ? "white" : isActive ? "teal.600" : "gray.500"
                  }
                  transition="all 0.2s"
                >
                  {isCompleted ? (
                    <Icon as={LuCheck} size="lg" strokeWidth={3} />
                  ) : (
                    <Icon as={step.icon} size="md" />
                  )}
                </Circle>
                <Text
                  fontSize="xs"
                  fontWeight={isActive ? "bold" : "medium"}
                  color={isActive ? "teal.700" : "gray.600"}
                  textAlign="center"
                  lineHeight="tight"
                >
                  {step.title}
                </Text>
              </VStack>

              {index < steps.length - 1 && (
                <Box
                  flex="1"
                  h="3px"
                  bg={index < currentStep ? "teal.600" : "gray.200"}
                  borderRadius="full"
                  mx={4}
                  alignSelf="center"
                  mt="-6"
                />
              )}
            </React.Fragment>
          );
        })}
      </HStack>
    </Box>
  );
}

