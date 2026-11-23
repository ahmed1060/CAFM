import {
  Button,
  ButtonGroup,
  Icon,
  Steps,
  type StepsRootProps,
} from "@chakra-ui/react";
import React from "react";
import { useTranslation } from "react-i18next";
import { FaCheck } from "react-icons/fa";

interface StepProps {
  title?: string;
  Component: React.ComponentType<any>;
}
interface BaseStepsProps extends Omit<StepsRootProps, "onStepChange"> {
  steps: StepProps[];
  step: number;
  onStepChange: (step: number) => void;
  onNext?: () => void;
  onPrev?: () => void;
  nextDisabled?: boolean;
  hideNext?: boolean;
  hidePrev?: boolean;
  submitText?: string;
  onSubmit?: () => void;
}
export default function BaseSteps({
  steps,
  step,
  onStepChange,
  onNext,
  onPrev,
  nextDisabled,
  hideNext,
  hidePrev,
  submitText,
  onSubmit,
  isUpdating,
  ...props
}: BaseStepsProps & { isUpdating?: boolean }) {
  const { t } = useTranslation();

  return (
    <Steps.Root
      step={step}
      onStepChange={(e) => onStepChange(e.step)}
      count={steps.length}
      {...props}
    >
      <Steps.List whiteSpace="nowrap" overflow="auto">
        {steps.map((stepItem, index) => (
          <Steps.Item
            key={index}
            index={index}
            title={stepItem.title}
            gap={!stepItem.title ? "0" : undefined}
          >
            <Steps.Indicator />
            {stepItem.title && <Steps.Title>{stepItem.title }</Steps.Title>}
            <Steps.Separator />
          </Steps.Item>
        ))}
      </Steps.List>

      {steps.map((stepItem, index) => (
        <Steps.Content key={index} index={index}>
          <stepItem.Component />
        </Steps.Content>
      ))}

      <ButtonGroup size="sm" variant="outline" justifyContent="space-between">
        {!hidePrev && (
          <Button
            onClick={(e) => {
              e.preventDefault();
              if (onPrev) onPrev();
              else onStepChange(Math.max(0, step - 1));
            }}
            disabled={step === 0}
          >
            {t("actions.prev")}
          </Button>
        )}

        {step < steps.length - 1 ? (
          !hideNext && (
            <Button
              variant="solid"
              onClick={(e) => {
                e.preventDefault();
                if (onNext) onNext();
                else onStepChange(Math.min(steps.length - 1, step + 1));
              }}
              disabled={nextDisabled}
            >
              {t("actions.next")}
            </Button>
          )
        ) : (
          <Button
            variant="solid"
            type="submit"
            form="base-form"
            disabled={nextDisabled}
            colorPalette=" green"
            onClick={onSubmit}
          >
            <Icon as={FaCheck} /> {submitText || t("actions.submit")}
          </Button>
        )}
      </ButtonGroup>
    </Steps.Root>
  );
}
